<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ContactController extends Controller
{
    public function index()
    {
        return view('contact.index');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|max:255',
            'category' => 'required|in:' . implode(',', array_keys(Contact::$categories)),
            'message'  => 'required|string|min:10|max:2000',
        ], [
            'name.required'     => 'お名前を入力してください。',
            'email.required'    => 'メールアドレスを入力してください。',
            'email.email'       => '有効なメールアドレスを入力してください。',
            'category.required' => 'お問い合わせ種別を選択してください。',
            'message.required'  => 'お問い合わせ内容を入力してください。',
            'message.min'       => 'お問い合わせ内容は10文字以上ご入力ください。',
            'message.max'       => 'お問い合わせ内容は2000文字以内でご入力ください。',
        ]);

        $data['user_id'] = Auth::id();

        Contact::create($data);

        return redirect()->route('contact.index')
            ->with('success', 'お問い合わせを受け付けました。担当者より3営業日以内にご連絡いたします。');
    }
}
