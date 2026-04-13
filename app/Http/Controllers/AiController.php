<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\Request;

class AiController extends Controller
{
    // AI商品説明生成（OpenAI GPT-4o）
    public function generateDescription(Request $request)
    {
        $request->validate([
            'name'      => 'required|string|max:255',
            'category'  => 'nullable|string',
            'condition' => 'nullable|string',
        ]);

        $apiKey = config('services.openai.key');

        if (!$apiKey) {
            // APIキー未設定時はダミー文言を返す
            return response()->json([
                'description' => "【{$request->name}】\n\n状態：{$request->condition}\n\n大切に使用してきた商品です。細かい傷や汚れはありますが、まだまだ十分に使用できます。ご不明な点はお気軽にコメントください。\n\n即購入OK・値下げ交渉もお気軽にどうぞ！",
            ]);
        }

        try {
            $prompt = "以下の商品情報をもとにフリマアプリ向けの商品説明文を日本語で200〜300文字で作成してください。\n商品名: {$request->name}\nカテゴリ: {$request->category}\n状態: {$request->condition}";

            $res = \Illuminate\Support\Facades\Http::withToken($apiKey)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model'       => 'gpt-4o-mini',
                    'messages'    => [['role' => 'user', 'content' => $prompt]],
                    'max_tokens'  => 400,
                    'temperature' => 0.7,
                ]);

            $text = $res->json('choices.0.message.content', '');
            return response()->json(['description' => trim($text)]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'AI生成に失敗しました。'], 500);
        }
    }

    // AI カテゴリ・タグ提案（商品名+説明から推論）
    public function suggestCategory(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string|max:3000',
        ]);

        $categories = Category::orderBy('name')->pluck('name')->implode(', ');
        $apiKey     = config('services.openai.key');

        if (!$apiKey) {
            // APIキー未設定時はキーワードマッチで擬似提案
            return $this->fallbackCategorySuggest($request->name, $request->description ?? '');
        }

        try {
            $prompt = <<<PROMPT
以下の商品情報から、最適なカテゴリを1つと関連タグを最大5個提案してください。
カテゴリは必ずこのリストから選んでください: {$categories}

商品名: {$request->name}
商品説明: {$request->description}

JSON形式で返してください（コードブロック不要）:
{"category": "カテゴリ名", "tags": ["タグ1", "タグ2", "タグ3"]}
PROMPT;

            $res = \Illuminate\Support\Facades\Http::withToken($apiKey)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model'       => 'gpt-4o-mini',
                    'messages'    => [['role' => 'user', 'content' => $prompt]],
                    'max_tokens'  => 150,
                    'temperature' => 0.3,
                ]);

            $text = trim($res->json('choices.0.message.content', '{}'));
            $data = json_decode($text, true);

            if (!$data || !isset($data['category'])) {
                return $this->fallbackCategorySuggest($request->name, $request->description ?? '');
            }

            // category_id を解決
            $category   = Category::where('name', $data['category'])->first();
            $data['category_id'] = $category?->id;

            return response()->json($data);
        } catch (\Exception) {
            return $this->fallbackCategorySuggest($request->name, $request->description ?? '');
        }
    }

    private function fallbackCategorySuggest(string $name, string $desc): \Illuminate\Http\JsonResponse
    {
        // キーワードベースの簡易マッチ
        $text  = mb_strtolower($name . ' ' . $desc);
        $rules = [
            'ファッション'   => ['服', 'シャツ', 'パンツ', 'コート', 'ジャケット', 'スニーカー', '靴', 'バッグ', '帽子', 'アクセサリー'],
            '電化製品'       => ['スマホ', 'iphone', 'android', 'pc', 'パソコン', 'タブレット', 'カメラ', 'イヤホン', '充電'],
            '本・コミック'   => ['本', '漫画', 'コミック', '小説', '雑誌', 'ビジネス書'],
            'スポーツ'       => ['スポーツ', 'ランニング', 'サッカー', '野球', 'テニス', 'ゴルフ', '筋トレ'],
            'おもちゃ・ゲーム' => ['ゲーム', 'プレステ', 'switch', 'フィギュア', 'レゴ', 'おもちゃ'],
            'インテリア'     => ['家具', '椅子', 'テーブル', 'ソファ', 'カーテン', 'ランプ'],
            'コスメ・美容'   => ['コスメ', '化粧', 'スキンケア', '香水', 'シャンプー'],
        ];

        $matched = 'その他';
        foreach ($rules as $cat => $keywords) {
            foreach ($keywords as $kw) {
                if (str_contains($text, $kw)) { $matched = $cat; break 2; }
            }
        }

        $category = Category::where('name', $matched)->first()
                 ?? Category::where('name', 'その他')->first();

        // 名詞抽出の代わりに商品名を分割してタグ候補を生成
        $words = preg_split('/[\s　・,、]+/u', $name);
        $tags  = collect($words)->filter(fn($w) => mb_strlen($w) >= 2)->take(5)->values()->all();

        return response()->json([
            'category'    => $matched,
            'category_id' => $category?->id,
            'tags'        => $tags,
        ]);
    }

    // AI価格提案
    public function suggestPrice(Request $request)
    {
        $categoryId = $request->input('category_id');
        $condition  = $request->input('condition');

        $query = Item::available()->where('payment_status', '!=', 'paid');

        if ($categoryId) $query->where('category_id', $categoryId);

        $stats = Item::available()
            ->when($categoryId, fn($q) => $q->where('category_id', $categoryId))
            ->when($condition, fn($q) => $q->where('condition', $condition))
            ->selectRaw('MIN(price) as min, MAX(price) as max, ROUND(AVG(price)) as avg, COUNT(*) as cnt')
            ->first();

        if (!$stats || $stats->cnt < 3) {
            return response()->json(['suggestion' => null, 'reason' => 'データが少なすぎます']);
        }

        // 相場の80%をサジェスト
        $suggested = (int) round($stats->avg * 0.85);

        return response()->json([
            'suggestion' => $suggested,
            'market_avg' => $stats->avg,
            'market_min' => $stats->min,
            'market_max' => $stats->max,
            'reason'     => "同カテゴリ・同状態 {$stats->cnt}件の平均価格から算出",
        ]);
    }
}
