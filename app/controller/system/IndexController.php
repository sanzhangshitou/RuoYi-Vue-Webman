<?php

namespace app\controller\system;

use support\Request;
use support\Response;

class IndexController
{
    public function index(Request $request): Response
    {
        return response(sprintf(
            '欢迎使用%s后台管理框架，当前版本：v%s，请通过前端地址访问。',
            (string) config('ruoyi.app.name', 'RuoYi'),
            (string) config('ruoyi.app.version', '3.9.2'),
        ));
    }

    public function view(Request $request)
    {
        return view('index/view', ['name' => 'webman']);
    }

    public function json(Request $request)
    {
        return json(['code' => 0, 'msg' => 'ok']);
    }

}
