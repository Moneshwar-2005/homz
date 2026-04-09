<?php
class HelpController
{
    public function index()
    {
        AuthMiddleware::check();
        
        view('help.index', [
            'title' => 'Software Guide & Documentation'
        ], 'app');
    }
}
