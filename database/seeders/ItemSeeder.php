<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\Tag;
use App\Models\User;
use App\Models\Review;
use App\Models\Purchase;
use App\Models\Favorite;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        // ─── ユーザー作成（10人）───────────────────────────
        $userData = [
            ['name' => '田中 花子',     'email' => 'user1@example.com', 'text' => 'ファッションが好きです。丁寧な取引を心がけています！'],
            ['name' => '鈴木 太郎',     'email' => 'user2@example.com', 'text' => 'ガジェット好きのエンジニアです。'],
            ['name' => '佐藤 美咲',     'email' => 'user3@example.com', 'text' => 'コスメ・雑貨を中心に出品中。即購入OK！'],
            ['name' => '山田 健太',     'email' => 'user4@example.com', 'text' => 'スポーツ用品多数出品中。値下げ交渉歓迎。'],
            ['name' => '渡辺 さくら',   'email' => 'user5@example.com', 'text' => '本・漫画大量放出中です。まとめ売り可。'],
            ['name' => '中村 拓也',     'email' => 'user6@example.com', 'text' => 'カメラ機材を中心に出品しています。'],
            ['name' => '小林 ゆい',     'email' => 'user7@example.com', 'text' => 'インテリア雑貨が好きで不用品を出品中。'],
            ['name' => '加藤 正樹',     'email' => 'user8@example.com', 'text' => 'ゲーム・フィギュア専門の出品者です。'],
            ['name' => '吉田 なな',     'email' => 'user9@example.com', 'text' => 'レディースファッションを定期的に出品。'],
            ['name' => '松本 駿介',     'email' => 'user10@example.com', 'text' => '家電・PC周辺機器の出品が多いです。'],
        ];

        $users = [];
        foreach ($userData as $d) {
            $users[] = User::firstOrCreate(
                ['email' => $d['email']],
                [
                    'name'               => $d['name'],
                    'password'           => Hash::make('password'),
                    'profile_text'       => $d['text'],
                    'email_verified_at'  => now(),
                    'is_verified_seller' => in_array($d['email'], ['user1@example.com', 'user2@example.com', 'user6@example.com']),
                ]
            );
        }

        $cats = Category::all()->keyBy('name');
        $conditions   = ['新品・未使用', '未使用に近い', '目立った傷や汚れなし', 'やや傷や汚れあり', '傷や汚れあり'];
        $fees         = ['送料込み（出品者負担）', '着払い（購入者負担）'];
        $days         = ['1〜2日で発送', '2〜3日で発送', '4〜7日で発送'];
        $areas        = ['北海道', '東京都', '大阪府', '愛知県', '福岡県', '神奈川県', '埼玉県', '全国'];

        // ─── 商品データ（100件）───────────────────────────
        $items = [
            // ── レディース（20件）
            ['name' => 'ユニクロ カシミヤセーター Mサイズ ネイビー',      'price' => 3200,  'cat' => 'レディース', 'cond' => 1, 'tags' => ['ユニクロ','セーター','カシミヤ','秋冬']],
            ['name' => 'ZARA フローラルワンピース Sサイズ',               'price' => 4500,  'cat' => 'レディース', 'cond' => 0, 'tags' => ['ZARA','ワンピース','花柄','春夏']],
            ['name' => 'H&M デニムジャケット インディゴブルー',           'price' => 2800,  'cat' => 'レディース', 'cond' => 2, 'tags' => ['H&M','デニム','ジャケット']],
            ['name' => 'しまむら リブニットスカート ベージュ Lサイズ',    'price' => 1500,  'cat' => 'レディース', 'cond' => 1, 'tags' => ['しまむら','スカート','ニット']],
            ['name' => 'GU ハイウエストパンツ ブラック Mサイズ',         'price' => 1200,  'cat' => 'レディース', 'cond' => 2, 'tags' => ['GU','パンツ','ハイウエスト']],
            ['name' => 'ノースフェイス フリースジャケット S',              'price' => 9800,  'cat' => 'レディース', 'cond' => 1, 'tags' => ['ノースフェイス','フリース','アウトドア']],
            ['name' => 'ルイヴィトン ミニポーチ（ダミエ）',               'price' => 48000, 'cat' => 'レディース', 'cond' => 2, 'tags' => ['ルイヴィトン','バッグ','ブランド','ポーチ']],
            ['name' => 'グッチ マフラー ウール ブラウン',                 'price' => 32000, 'cat' => 'レディース', 'cond' => 1, 'tags' => ['グッチ','マフラー','ブランド','ウール']],
            ['name' => '無印良品 オーガニックコットンTシャツ 3枚セット',  'price' => 2200,  'cat' => 'レディース', 'cond' => 0, 'tags' => ['無印良品','Tシャツ','オーガニック']],
            ['name' => 'アディダス レギンス タイツ Mサイズ',             'price' => 3500,  'cat' => 'レディース', 'cond' => 1, 'tags' => ['アディダス','レギンス','スポーツ']],
            ['name' => 'コーチ レザーウォレット ピンク',                  'price' => 15000, 'cat' => 'レディース', 'cond' => 2, 'tags' => ['コーチ','財布','レザー','ブランド']],
            ['name' => 'ストライプトップス 白×ネイビー フリーサイズ',    'price' => 980,   'cat' => 'レディース', 'cond' => 3, 'tags' => ['トップス','ストライプ','マリン']],
            ['name' => 'バーバリー チェック スカーフ',                    'price' => 25000, 'cat' => 'レディース', 'cond' => 1, 'tags' => ['バーバリー','スカーフ','チェック','ブランド']],
            ['name' => 'パタゴニア ダウンベスト Sサイズ ブラック',       'price' => 11000, 'cat' => 'レディース', 'cond' => 1, 'tags' => ['パタゴニア','ダウン','アウトドア']],
            ['name' => 'ニューバランス スニーカー 996 24cm',              'price' => 6800,  'cat' => 'レディース', 'cond' => 2, 'tags' => ['ニューバランス','スニーカー','シューズ']],
            ['name' => 'アグ ムートンブーツ 24.5cm チェスナット',        'price' => 14000, 'cat' => 'レディース', 'cond' => 2, 'tags' => ['アグ','ブーツ','ムートン','冬']],
            ['name' => 'トートバッグ キャンバス ナチュラル 大容量',       'price' => 1800,  'cat' => 'レディース', 'cond' => 0, 'tags' => ['トートバッグ','キャンバス','エコ']],
            ['name' => 'シアーブラウス オフホワイト Sサイズ',            'price' => 2600,  'cat' => 'レディース', 'cond' => 0, 'tags' => ['ブラウス','シアー','オフィス']],
            ['name' => 'デニムショートパンツ ブルー 26インチ',           'price' => 2100,  'cat' => 'レディース', 'cond' => 2, 'tags' => ['デニム','ショートパンツ','夏']],
            ['name' => 'ハンドバッグ フェイクレザー キャメル',           'price' => 4200,  'cat' => 'レディース', 'cond' => 1, 'tags' => ['ハンドバッグ','フェイクレザー','通勤']],

            // ── メンズ（15件）
            ['name' => 'ユニクロ ウルトラライトダウンベスト Mサイズ',    'price' => 4500,  'cat' => 'メンズ', 'cond' => 1, 'tags' => ['ユニクロ','ダウン','軽量']],
            ['name' => 'ナイキ エアフォース1 27cm ホワイト',             'price' => 12000, 'cat' => 'メンズ', 'cond' => 1, 'tags' => ['ナイキ','スニーカー','エアフォース1']],
            ['name' => 'ビジネスシャツ 5枚セット（白・青・グレー）',      'price' => 5800,  'cat' => 'メンズ', 'cond' => 0, 'tags' => ['ビジネスシャツ','スーツ','まとめ売り']],
            ['name' => 'コムデギャルソン Tシャツ XLサイズ',              'price' => 18000, 'cat' => 'メンズ', 'cond' => 1, 'tags' => ['コムデギャルソン','Tシャツ','ブランド']],
            ['name' => 'リーバイス 501 W32L30 インディゴ',               'price' => 7500,  'cat' => 'メンズ', 'cond' => 2, 'tags' => ['リーバイス','デニム','ジーンズ']],
            ['name' => 'アベイシングエイプ パーカー グレー L',            'price' => 22000, 'cat' => 'メンズ', 'cond' => 2, 'tags' => ['BAPE','パーカー','ストリート']],
            ['name' => 'スーツ セットアップ ネイビー L（未使用）',        'price' => 19000, 'cat' => 'メンズ', 'cond' => 0, 'tags' => ['スーツ','セットアップ','フォーマル']],
            ['name' => 'アシックス ランニングシューズ 26.5cm',           'price' => 5500,  'cat' => 'メンズ', 'cond' => 2, 'tags' => ['アシックス','ランニング','スポーツ']],
            ['name' => 'ステューシー フリース プルオーバー M',            'price' => 8500,  'cat' => 'メンズ', 'cond' => 1, 'tags' => ['ステューシー','フリース','ストリート']],
            ['name' => 'ポーター タンカーリュック ブラック',              'price' => 28000, 'cat' => 'メンズ', 'cond' => 1, 'tags' => ['ポーター','リュック','バッグ']],
            ['name' => 'ラルフローレン ポロシャツ Mサイズ ネイビー',     'price' => 6800,  'cat' => 'メンズ', 'cond' => 1, 'tags' => ['ラルフローレン','ポロシャツ','ブランド']],
            ['name' => 'モンベル レインジャケット Lサイズ',              'price' => 12000, 'cat' => 'メンズ', 'cond' => 1, 'tags' => ['モンベル','レイン','アウトドア']],
            ['name' => 'チノパン カーキ W31L32',                         'price' => 3200,  'cat' => 'メンズ', 'cond' => 2, 'tags' => ['チノパン','カジュアル']],
            ['name' => 'ヴァンズ オールドスクール 26cm ブラック',        'price' => 4800,  'cat' => 'メンズ', 'cond' => 2, 'tags' => ['ヴァンズ','スニーカー','スケート']],
            ['name' => 'バーバリー メンズ 財布 ブラウン',                'price' => 35000, 'cat' => 'メンズ', 'cond' => 2, 'tags' => ['バーバリー','財布','ブランド']],

            // ── 家電・スマホ（15件）
            ['name' => 'iPhone 14 Pro 256GB スペースブラック（SIMフリー）', 'price' => 89000, 'cat' => '家電・スマホ・カメラ', 'cond' => 1, 'tags' => ['iPhone','Apple','スマートフォン','SIMフリー']],
            ['name' => 'AirPods Pro 第2世代 イヤホン',                   'price' => 26000, 'cat' => '家電・スマホ・カメラ', 'cond' => 1, 'tags' => ['AirPods','Apple','イヤホン','ノイズキャンセル']],
            ['name' => 'MacBook Air M2 13インチ スターライト',            'price' => 135000,'cat' => '家電・スマホ・カメラ', 'cond' => 1, 'tags' => ['MacBook','Apple','ノートPC','M2']],
            ['name' => 'Galaxy S24 Ultra ブラック（256GB）',              'price' => 95000, 'cat' => '家電・スマホ・カメラ', 'cond' => 0, 'tags' => ['Samsung','Galaxy','Android','スマートフォン']],
            ['name' => 'Sony WH-1000XM5 ヘッドホン ブラック',            'price' => 28000, 'cat' => '家電・スマホ・カメラ', 'cond' => 1, 'tags' => ['Sony','ヘッドホン','ノイキャン','Bluetooth']],
            ['name' => 'iPad Air 第5世代 64GB Wi-Fi パープル',           'price' => 52000, 'cat' => '家電・スマホ・カメラ', 'cond' => 1, 'tags' => ['iPad','Apple','タブレット']],
            ['name' => 'Anker PowerCore 20000 モバイルバッテリー',       'price' => 3500,  'cat' => '家電・スマホ・カメラ', 'cond' => 1, 'tags' => ['Anker','モバイルバッテリー','充電']],
            ['name' => 'ソニー α7IV ボディ（1万ショット以下）',          'price' => 265000,'cat' => '家電・スマホ・カメラ', 'cond' => 1, 'tags' => ['Sony','α7IV','カメラ','フルサイズ']],
            ['name' => 'Nintendo Switch（有機EL）ホワイト',              'price' => 32000, 'cat' => '家電・スマホ・カメラ', 'cond' => 1, 'tags' => ['Switch','任天堂','ゲーム機']],
            ['name' => 'PS5 ディスクあり版（保証書あり）',               'price' => 55000, 'cat' => '家電・スマホ・カメラ', 'cond' => 1, 'tags' => ['PS5','ソニー','ゲーム機']],
            ['name' => 'ダイソン V12 コードレス掃除機',                  'price' => 48000, 'cat' => '家電・スマホ・カメラ', 'cond' => 1, 'tags' => ['ダイソン','掃除機','コードレス']],
            ['name' => 'Kindle Paperwhite 第11世代（広告なし）',         'price' => 9800,  'cat' => '家電・スマホ・カメラ', 'cond' => 1, 'tags' => ['Kindle','Amazon','電子書籍']],
            ['name' => 'BOSE SoundLink Mini Bluetoothスピーカー',        'price' => 14000, 'cat' => '家電・スマホ・カメラ', 'cond' => 2, 'tags' => ['BOSE','スピーカー','Bluetooth']],
            ['name' => 'Apple Watch Series 9 45mm GPSモデル',           'price' => 42000, 'cat' => '家電・スマホ・カメラ', 'cond' => 0, 'tags' => ['Apple Watch','スマートウォッチ','Apple']],
            ['name' => 'GoPro HERO12 Black セット',                      'price' => 38000, 'cat' => '家電・スマホ・カメラ', 'cond' => 1, 'tags' => ['GoPro','アクションカメラ','動画']],

            // ── 本・音楽・ゲーム（15件）
            ['name' => '鬼滅の刃 全23巻 セット',                         'price' => 14000, 'cat' => '本・音楽・ゲーム', 'cond' => 2, 'tags' => ['鬼滅の刃','漫画','全巻セット']],
            ['name' => '進撃の巨人 全34巻 完結セット',                   'price' => 19000, 'cat' => '本・音楽・ゲーム', 'cond' => 2, 'tags' => ['進撃の巨人','漫画','全巻セット','完結']],
            ['name' => 'ONE PIECE 1〜100巻 まとめ売り',                  'price' => 45000, 'cat' => '本・音楽・ゲーム', 'cond' => 3, 'tags' => ['ワンピース','漫画','まとめ売り']],
            ['name' => 'ゼルダの伝説 ティアーズオブザキングダム Switch', 'price' => 5800,  'cat' => '本・音楽・ゲーム', 'cond' => 1, 'tags' => ['ゼルダ','Switch','任天堂','ゲーム']],
            ['name' => 'ファイナルファンタジー XVI PS5',                 'price' => 4500,  'cat' => '本・音楽・ゲーム', 'cond' => 1, 'tags' => ['FF16','PS5','RPG','ゲーム']],
            ['name' => 'エルデンリング Deluxe Edition PS5',              'price' => 7800,  'cat' => '本・音楽・ゲーム', 'cond' => 0, 'tags' => ['エルデンリング','PS5','ゲーム']],
            ['name' => 'Python入門 完全ガイド 改訂版',                   'price' => 1200,  'cat' => '本・音楽・ゲーム', 'cond' => 1, 'tags' => ['Python','プログラミング','技術書']],
            ['name' => 'TOEIC公式問題集 10冊セット',                     'price' => 6500,  'cat' => '本・音楽・ゲーム', 'cond' => 2, 'tags' => ['TOEIC','英語','問題集','資格']],
            ['name' => 'スピッツ ベストアルバム CD',                     'price' => 1800,  'cat' => '本・音楽・ゲーム', 'cond' => 1, 'tags' => ['スピッツ','CD','音楽','J-POP']],
            ['name' => 'あつまれどうぶつの森 Switch ソフト',             'price' => 3200,  'cat' => '本・音楽・ゲーム', 'cond' => 1, 'tags' => ['あつ森','Switch','任天堂']],
            ['name' => '鋼の錬金術師 全27巻',                            'price' => 11000, 'cat' => '本・音楽・ゲーム', 'cond' => 2, 'tags' => ['ハガレン','漫画','全巻セット']],
            ['name' => 'マーケティング入門 ビジネス書3冊セット',         'price' => 2800,  'cat' => '本・音楽・ゲーム', 'cond' => 2, 'tags' => ['マーケティング','ビジネス書','まとめ売り']],
            ['name' => 'ポケモンSV ソフト（スカーレット）Switch',        'price' => 4800,  'cat' => '本・音楽・ゲーム', 'cond' => 0, 'tags' => ['ポケモン','Switch','RPG']],
            ['name' => '呪術廻戦 1〜24巻',                               'price' => 13000, 'cat' => '本・音楽・ゲーム', 'cond' => 1, 'tags' => ['呪術廻戦','漫画','全巻']],
            ['name' => 'モノポリー スタンダード版 ボードゲーム',         'price' => 3500,  'cat' => '本・音楽・ゲーム', 'cond' => 1, 'tags' => ['モノポリー','ボードゲーム','パーティー']],

            // ── インテリア（10件）
            ['name' => 'IKEA KALLAX 4×4 シェルフ ホワイト',             'price' => 8500,  'cat' => 'インテリア・住まい', 'cond' => 2, 'tags' => ['IKEA','棚','収納','シェルフ']],
            ['name' => '山善 キャンプ用 折りたたみテーブル',             'price' => 4200,  'cat' => 'インテリア・住まい', 'cond' => 1, 'tags' => ['キャンプ','テーブル','アウトドア']],
            ['name' => 'フラワーベース ガラス 3点セット',               'price' => 2800,  'cat' => 'インテリア・住まい', 'cond' => 0, 'tags' => ['花瓶','フラワーベース','インテリア']],
            ['name' => '加湿器 超音波式 LADYBUG ホワイト',              'price' => 5800,  'cat' => 'インテリア・住まい', 'cond' => 1, 'tags' => ['加湿器','冬','乾燥対策']],
            ['name' => 'ルームランプ 間接照明 調光式 USB給電',          'price' => 3200,  'cat' => 'インテリア・住まい', 'cond' => 0, 'tags' => ['照明','間接照明','リラックス']],
            ['name' => '観葉植物 モンステラ 鉢付き',                    'price' => 3500,  'cat' => 'インテリア・住まい', 'cond' => 0, 'tags' => ['観葉植物','モンステラ','グリーン']],
            ['name' => 'ラグ 2畳 グレー ふわふわ',                      'price' => 6800,  'cat' => 'インテリア・住まい', 'cond' => 1, 'tags' => ['ラグ','カーペット','グレー']],
            ['name' => 'アロマディフューザー ウッド調 100ml',            'price' => 4200,  'cat' => 'インテリア・住まい', 'cond' => 0, 'tags' => ['アロマ','ディフューザー','リラックス']],
            ['name' => '時計 壁掛け 北欧風 直径30cm ブラック',          'price' => 3800,  'cat' => 'インテリア・住まい', 'cond' => 1, 'tags' => ['時計','壁掛け','北欧','インテリア']],
            ['name' => 'クッション カバー 45×45 2枚セット リネン',      'price' => 1800,  'cat' => 'インテリア・住まい', 'cond' => 0, 'tags' => ['クッションカバー','リネン','北欧']],

            // ── コスメ・美容（10件）
            ['name' => 'NARS リップスティック 4本セット 未使用',         'price' => 8500,  'cat' => 'コスメ・美容', 'cond' => 0, 'tags' => ['NARS','リップ','コスメ','未使用']],
            ['name' => 'SK-II フェイシャルトリートメントエッセンス 230ml', 'price' => 12000, 'cat' => 'コスメ・美容', 'cond' => 0, 'tags' => ['SKII','化粧水','スキンケア','美容液']],
            ['name' => 'エスティローダー ファンデーション セット',       'price' => 9800,  'cat' => 'コスメ・美容', 'cond' => 0, 'tags' => ['エスティローダー','ファンデーション','コスメ']],
            ['name' => 'KOSE 雪肌精 化粧水・乳液セット 大容量',         'price' => 5500,  'cat' => 'コスメ・美容', 'cond' => 0, 'tags' => ['雪肌精','スキンケア','化粧水','乳液']],
            ['name' => 'ランコム マスカラ ヒプノーズ 3本',               'price' => 6200,  'cat' => 'コスメ・美容', 'cond' => 0, 'tags' => ['ランコム','マスカラ','コスメ']],
            ['name' => 'CANMAKE パレット アイシャドウ 5点セット',        'price' => 2200,  'cat' => 'コスメ・美容', 'cond' => 1, 'tags' => ['CANMAKE','アイシャドウ','プチプラ']],
            ['name' => 'ケラスターゼ シャンプー＆トリートメント セット', 'price' => 7800,  'cat' => 'コスメ・美容', 'cond' => 0, 'tags' => ['ケラスターゼ','シャンプー','ヘアケア']],
            ['name' => 'DHC 薬用リップクリーム 10本セット',             'price' => 3200,  'cat' => 'コスメ・美容', 'cond' => 0, 'tags' => ['DHC','リップクリーム','まとめ売り']],
            ['name' => 'ドクターシーラボ BBクリーム SPF50+ PA++++',      'price' => 4500,  'cat' => 'コスメ・美容', 'cond' => 0, 'tags' => ['ドクターシーラボ','BBクリーム','UV']],
            ['name' => 'ルナソル スキンモデリングアイズ 2点',            'price' => 5800,  'cat' => 'コスメ・美容', 'cond' => 1, 'tags' => ['ルナソル','アイシャドウ','デパコス']],

            // ── おもちゃ・ホビー（8件）
            ['name' => 'レゴ テクニック 42151 ブガッティ ボロン',       'price' => 19000, 'cat' => 'おもちゃ・ホビー', 'cond' => 0, 'tags' => ['レゴ','テクニック','ブガッティ']],
            ['name' => 'ガンダム MG 1/100 νガンダム Ver.Ka',           'price' => 8500,  'cat' => 'おもちゃ・ホビー', 'cond' => 1, 'tags' => ['ガンプラ','MG','νガンダム']],
            ['name' => 'ONE PIECE ゾロ フィギュア 完成品',              'price' => 6800,  'cat' => 'おもちゃ・ホビー', 'cond' => 1, 'tags' => ['ワンピース','フィギュア','ゾロ']],
            ['name' => 'ラジコン ドローン DJI Mini 3 Pro',              'price' => 62000, 'cat' => 'おもちゃ・ホビー', 'cond' => 1, 'tags' => ['DJI','ドローン','空撮','ラジコン']],
            ['name' => 'UNO カード 3セット まとめ売り',                 'price' => 1200,  'cat' => 'おもちゃ・ホビー', 'cond' => 1, 'tags' => ['UNO','カードゲーム','パーティー']],
            ['name' => 'プラレール 路線セット 100ピース以上',           'price' => 8500,  'cat' => 'おもちゃ・ホビー', 'cond' => 2, 'tags' => ['プラレール','電車','子供','おもちゃ']],
            ['name' => 'ポケモンカード スカーレット・バイオレット BOX', 'price' => 9800,  'cat' => 'おもちゃ・ホビー', 'cond' => 0, 'tags' => ['ポケカ','ポケモンカード','トレカ']],
            ['name' => 'ハーモニカ 10穴 HOHNER スペシャル20',          'price' => 5200,  'cat' => 'おもちゃ・ホビー', 'cond' => 1, 'tags' => ['ハーモニカ','楽器','HOHNER']],

            // ── スポーツ・レジャー（7件）
            ['name' => 'ヨガマット 6mm 天然ゴム ネイビー',              'price' => 5800,  'cat' => 'スポーツ・レジャー', 'cond' => 0, 'tags' => ['ヨガ','ヨガマット','フィットネス']],
            ['name' => 'バドミントン ラケット ヨネックス 2本セット',    'price' => 8500,  'cat' => 'スポーツ・レジャー', 'cond' => 1, 'tags' => ['バドミントン','ヨネックス','ラケット']],
            ['name' => 'モンベル テント ステラリッジ 2型',              'price' => 45000, 'cat' => 'スポーツ・レジャー', 'cond' => 1, 'tags' => ['モンベル','テント','キャンプ']],
            ['name' => 'スノーボード 板 + ビンディング 160cm',          'price' => 28000, 'cat' => 'スポーツ・レジャー', 'cond' => 2, 'tags' => ['スノーボード','ウィンタースポーツ']],
            ['name' => 'ダンベル 10kg × 2個セット',                     'price' => 6800,  'cat' => 'スポーツ・レジャー', 'cond' => 1, 'tags' => ['ダンベル','筋トレ','トレーニング']],
            ['name' => '卓球 ラケット + ラバー バタフライ',             'price' => 9500,  'cat' => 'スポーツ・レジャー', 'cond' => 1, 'tags' => ['卓球','バタフライ','ラケット']],
            ['name' => 'コールマン インフィニティチェア アウトドア',    'price' => 12000, 'cat' => 'スポーツ・レジャー', 'cond' => 1, 'tags' => ['コールマン','キャンプチェア','アウトドア']],
        ];

        // ─── 追加のテスト商品（写真=商品名のダミー画像が自動生成される） ─────────
        // 個人開発で商品が増え続けない前提でも、一覧/検索/購入フローを試せる量を確保する。
        $items = array_merge($items, [
            // レディース（追加）
            ['name' => 'SNIDEL プリーツスカート 0サイズ グレー',            'price' => 5200,  'cat' => 'レディース', 'cond' => 1, 'tags' => ['SNIDEL','スカート','プリーツ']],
            ['name' => 'CONVERSE オールスター 24cm 黒',                    'price' => 3800,  'cat' => 'レディース', 'cond' => 2, 'tags' => ['コンバース','スニーカー']],
            ['name' => 'Mila Owen ニットカーディガン アイボリー',          'price' => 4600,  'cat' => 'レディース', 'cond' => 1, 'tags' => ['カーディガン','ニット','秋冬']],
            ['name' => 'Ray BEAMS トレンチコート ベージュ',               'price' => 9800,  'cat' => 'レディース', 'cond' => 2, 'tags' => ['BEAMS','トレンチ','アウター']],
            ['name' => 'gelato pique ルームウェア 上下セット',             'price' => 6900,  'cat' => 'レディース', 'cond' => 1, 'tags' => ['ジェラピケ','ルームウェア']],

            // メンズ（追加）
            ['name' => 'Patagonia レトロX ジャケット Mサイズ',             'price' => 17800, 'cat' => 'メンズ', 'cond' => 2, 'tags' => ['Patagonia','フリース','アウトドア']],
            ['name' => 'THE NORTH FACE マウンテンパーカー L ブラック',     'price' => 19800, 'cat' => 'メンズ', 'cond' => 2, 'tags' => ['ノースフェイス','アウター']],
            ['name' => '革靴 ストレートチップ 26.5cm 黒',                 'price' => 8800,  'cat' => 'メンズ', 'cond' => 2, 'tags' => ['革靴','ビジネス']],
            ['name' => '腕時計 セイコー 5 自動巻き',                       'price' => 12000, 'cat' => 'メンズ', 'cond' => 2, 'tags' => ['SEIKO','腕時計']],
            ['name' => 'チャンピオン リバースウィーブ スウェット L',      'price' => 6500,  'cat' => 'メンズ', 'cond' => 1, 'tags' => ['Champion','スウェット']],

            // 家電・スマホ・カメラ（追加）
            ['name' => 'キーボード Logicool MX Keys Mini',                 'price' => 9800,  'cat' => '家電・スマホ・カメラ', 'cond' => 1, 'tags' => ['Logicool','キーボード','MX']],
            ['name' => 'モニター Dell 24インチ フルHD',                     'price' => 12000, 'cat' => '家電・スマホ・カメラ', 'cond' => 2, 'tags' => ['Dell','モニター']],
            ['name' => 'ルーター Buffalo Wi-Fi 6',                          'price' => 4200,  'cat' => '家電・スマホ・カメラ', 'cond' => 2, 'tags' => ['Buffalo','Wi-Fi6','ルーター']],
            ['name' => 'カメラレンズ SIGMA 30mm F1.4（Eマウント）',          'price' => 28000, 'cat' => '家電・スマホ・カメラ', 'cond' => 2, 'tags' => ['SIGMA','レンズ','Eマウント']],
            ['name' => '外付けSSD Samsung T7 1TB',                           'price' => 11000, 'cat' => '家電・スマホ・カメラ', 'cond' => 1, 'tags' => ['Samsung','SSD','ストレージ']],

            // 本・音楽・ゲーム（追加）
            ['name' => 'Nintendo Switch Proコントローラー',                 'price' => 5200,  'cat' => '本・音楽・ゲーム', 'cond' => 2, 'tags' => ['Switch','コントローラー']],
            ['name' => 'スーパーマリオ オデッセイ Switch',                 'price' => 3800,  'cat' => '本・音楽・ゲーム', 'cond' => 1, 'tags' => ['マリオ','Switch']],
            ['name' => 'ジョジョの奇妙な冒険 1〜63巻 セット',               'price' => 24000, 'cat' => '本・音楽・ゲーム', 'cond' => 3, 'tags' => ['ジョジョ','漫画','全巻セット']],
            ['name' => 'YOASOBI アルバム THE BOOK',                          'price' => 2200,  'cat' => '本・音楽・ゲーム', 'cond' => 1, 'tags' => ['YOASOBI','CD']],
            ['name' => 'ゲーム実況向け USBマイク コンデンサーマイク',       'price' => 4900,  'cat' => '本・音楽・ゲーム', 'cond' => 1, 'tags' => ['マイク','配信','実況']],

            // インテリア・住まい（追加）
            ['name' => 'ニトリ 低反発まくら ホワイト',                       'price' => 1800,  'cat' => 'インテリア・住まい', 'cond' => 1, 'tags' => ['ニトリ','まくら']],
            ['name' => 'ホットプレート たこ焼きプレート付き',               'price' => 3200,  'cat' => 'インテリア・住まい', 'cond' => 2, 'tags' => ['キッチン','家電']],
            ['name' => 'キッチンスケール 0.1g単位 デジタル',               'price' => 1200,  'cat' => 'インテリア・住まい', 'cond' => 0, 'tags' => ['スケール','料理']],
            ['name' => '収納ケース クリア 4個セット',                        'price' => 1600,  'cat' => 'インテリア・住まい', 'cond' => 1, 'tags' => ['収納','ケース']],
            ['name' => '電気ケトル 1.0L ブラック',                           'price' => 2400,  'cat' => 'インテリア・住まい', 'cond' => 2, 'tags' => ['ケトル','キッチン']],

            // コスメ・美容（追加）
            ['name' => 'ReFa カラット 美顔ローラー',                         'price' => 12000, 'cat' => 'コスメ・美容', 'cond' => 2, 'tags' => ['ReFa','美容']],
            ['name' => 'SALONIA ストレートアイロン 24mm',                   'price' => 3200,  'cat' => 'コスメ・美容', 'cond' => 1, 'tags' => ['ヘアアイロン','SALONIA']],
            ['name' => '無印良品 アロマオイル ラベンダー 2本',              'price' => 1800,  'cat' => 'コスメ・美容', 'cond' => 0, 'tags' => ['無印良品','アロマ']],
            ['name' => 'シートマスク 大容量 30枚セット',                     'price' => 1500,  'cat' => 'コスメ・美容', 'cond' => 0, 'tags' => ['パック','スキンケア']],
            ['name' => '香水 CHANEL チャンス 50ml',                          'price' => 9800,  'cat' => 'コスメ・美容', 'cond' => 2, 'tags' => ['CHANEL','香水']],

            // おもちゃ・ホビー（追加）
            ['name' => '一番くじ ドラゴンボール フィギュア A賞',            'price' => 6800,  'cat' => 'おもちゃ・ホビー', 'cond' => 1, 'tags' => ['ドラゴンボール','フィギュア']],
            ['name' => 'トミカ プレミアム まとめ売り 10台',                 'price' => 4200,  'cat' => 'おもちゃ・ホビー', 'cond' => 1, 'tags' => ['トミカ','ミニカー']],
            ['name' => 'psa10 ポケモンカードゲーム',                         'price' => 45000, 'cat' => 'おもちゃ・ホビー', 'cond' => 0, 'tags' => ['PSA10','ポケカ','鑑定']],
            ['name' => 'ぬいぐるみ 大きめ クマ 60cm',                        'price' => 2500,  'cat' => 'おもちゃ・ホビー', 'cond' => 2, 'tags' => ['ぬいぐるみ','クマ']],
            ['name' => 'プラモデル 工具セット ニッパー付き',                'price' => 1800,  'cat' => 'おもちゃ・ホビー', 'cond' => 0, 'tags' => ['プラモデル','工具']],

            // スポーツ・レジャー（追加）
            ['name' => 'テニスラケット 硬式 2本セット',                      'price' => 7500,  'cat' => 'スポーツ・レジャー', 'cond' => 2, 'tags' => ['テニス','ラケット']],
            ['name' => 'ランニングウォッチ GPS 心拍計',                      'price' => 8200,  'cat' => 'スポーツ・レジャー', 'cond' => 1, 'tags' => ['ランニング','GPS']],
            ['name' => 'キャンプ バーナー ガス対応',                          'price' => 3500,  'cat' => 'スポーツ・レジャー', 'cond' => 1, 'tags' => ['キャンプ','バーナー']],
            ['name' => '折りたたみ自転車 20インチ ブラック',                  'price' => 18000, 'cat' => 'スポーツ・レジャー', 'cond' => 3, 'tags' => ['自転車','折りたたみ']],
            ['name' => '登山用 バックパック 30L',                              'price' => 6800,  'cat' => 'スポーツ・レジャー', 'cond' => 2, 'tags' => ['登山','バックパック']],
        ]);

        $descriptions = [
            '丁寧に使用しておりました。目立った傷・汚れはありません。気になる点がございましたらコメントください。即購入OKです！',
            '自宅保管品です。写真をよくご確認の上、ご購入ください。値下げ交渉もお気軽にどうぞ！',
            '使用期間は約1年です。まだまだ現役で使えます。丁寧に梱包してお送りします。',
            '未使用品です。自分には不要となったため出品します。完品・付属品あり。',
            '定価より大幅にお得です。早い者勝ちです！コメントなし即購入歓迎します。',
            '友人からいただきましたが使わないため出品します。保管品のため若干の汚れはご了承ください。',
            '購入後ほとんど使っていません。箱・タグあります。お値下げ可能ですのでご相談ください。',
            'もったいないので出品します。まだまだ十分に使えます。ノークレームノーリターンでお願いします。',
        ];

        Storage::disk('public')->makeDirectory('items');

        $this->command?->info('画像を取得しながら商品を作成します（全件実写 / 失敗時は停止）');
        $bar = $this->command?->getOutput()?->createProgressBar(count($items));
        $bar?->start();

        foreach ($items as $idx => $d) {
            $cat  = $cats->get($d['cat']);
            $user = $users[$idx % count($users)];
            $isSold = in_array($idx, [2, 5, 8, 12, 18, 25, 30, 42, 55, 68]);

            $item = Item::firstOrCreate(
                ['name' => $d['name'], 'user_id' => $user->id],
                [
                    'category_id'        => $cat?->id,
                    'description'        => $d['name'] . "の出品です。\n\n" . $descriptions[$idx % count($descriptions)],
                    'price'              => $d['price'],
                    'condition'          => $conditions[$d['cond']],
                    'shipping_fee_burden'=> $fees[$idx % 2],
                    'shipping_area'      => $areas[$idx % count($areas)],
                    'shipping_days'      => $days[$idx % 3],
                    'is_sold'            => $isSold,
                    'is_draft'           => false,
                    'stock_quantity'     => $isSold ? 0 : rand(1, 3),
                    'sold_quantity'      => $isSold ? 1 : 0,
                ]
            );

            // 画像: ネットからカテゴリに近い「実写」画像を必ず取得する（SVGフォールバック無し）
            // 取得できない場合はSeederを失敗させ、"写真ゼロ" の状態で完了させない。
            // 以前の picsum_ / seed_ 画像が入っている場合も置き換える。
            if (!$item->image_path || str_contains($item->image_path, 'picsum_') || str_contains($item->image_path, 'seed_')) {
                $photoPath = $this->fetchPhotoForItemOrFail($item->id, $item->name, (string) $d['cat'], $idx);
                $item->updateQuietly(['image_path' => $photoPath]);
            }

            // タグ付与
            foreach ($d['tags'] as $tagName) {
                $tag = Tag::firstOrCreate(['name' => $tagName]);
                $item->tags()->syncWithoutDetaching([$tag->id]);
            }

            // ランダムでお気に入り（2〜5件）
            $favUsers = collect($users)->random(rand(2, 5));
            foreach ($favUsers as $fu) {
                if ($fu->id !== $user->id) {
                    Favorite::firstOrCreate(['user_id' => $fu->id, 'item_id' => $item->id]);
                }
            }

            $bar?->advance();
        }

        $bar?->finish();
        $this->command?->newLine();
        $this->command->info('✓ 商品シード完了: ' . count($items) . '件');
    }

    private function fetchPhotoForItemOrFail(int $itemId, string $itemName, string $categoryName, int $idx): string
    {
        // Picsum (real photos, deterministic, stable, no API key)
        $seed = abs(crc32($itemName . '|' . $categoryName . '|' . $idx));
        $url = "https://picsum.photos/seed/{$seed}/800/800";
        $saved = $this->tryDownloadImage($url, "items/photo_{$itemId}", 10_000);
        if ($saved) return $saved;

        throw new \RuntimeException("Seeder画像取得に失敗しました（picsum）: item_id={$itemId}, category={$categoryName}, name={$itemName}");
    }

    private function loremFlickrTags(string $itemName, string $categoryName): array
    {
        $base = match ($categoryName) {
            'レディース'           => ['fashion', 'women'],
            'メンズ'               => ['fashion', 'men'],
            '家電・スマホ・カメラ' => ['electronics', 'gadget'],
            '本・音楽・ゲーム'     => ['book', 'game'],
            'インテリア・住まい'   => ['interior', 'home'],
            'コスメ・美容'         => ['cosmetics', 'beauty'],
            'おもちゃ・ホビー'     => ['toy', 'hobby'],
            'スポーツ・レジャー'   => ['sport', 'outdoor'],
            default                => ['product'],
        };

        // 商品名から英数字キーワードを抽出（例: iPhone, PS5, DJI, Dell, 30mm）
        $extra = [];
        if (preg_match_all('/[A-Za-z0-9]{2,}/', $itemName, $m)) {
            $extra = array_slice(array_map(fn ($s) => strtolower($s), $m[0]), 0, 2);
        }

        return array_values(array_unique(array_merge($base, $extra)));
    }

    private function tryDownloadImage(string $url, string $basename, int $minBytes): ?string
    {
        try {
            $res = Http::withHeaders([
                'User-Agent' => 'furima-app seeder (dev)',
                'Accept' => 'image/*',
            ])->timeout(25)->retry(3, 300)->get($url);

            if (!$res->successful()) return null;

            $contentType = $res->header('Content-Type', '');
            if (!str_starts_with($contentType, 'image/')) return null;

            $body = $res->body();
            if (strlen($body) < $minBytes) return null;

            $ext = match (true) {
                str_contains($contentType, 'png')  => 'png',
                str_contains($contentType, 'webp') => 'webp',
                str_contains($contentType, 'jpeg') => 'jpg',
                str_contains($contentType, 'jpg')  => 'jpg',
                default => 'jpg',
            };

            $filename = "{$basename}.{$ext}";
            Storage::disk('public')->put($filename, $body);
            return $filename;
        } catch (\Throwable) {
            return null;
        }
    }
}
