<?php

namespace App\Providers\Wirechat;

use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelProvider;
use Wirechat\Wirechat\Support\Color;

class ChatsPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('chats')
            ->path('chats')
            ->middleware(['web', 'auth'])
            ->default()
            ->layout('layouts.chat')
            ->favicon(asset('favicon.ico'))
            ->colors(['primary' => Color::Violet])
            ->heading('Obrolan')
            ->chatsSearch()
            ->unreadIndicator()
            ->attachments()
            ->fileAttachments()
            ->mediaAttachments()
            ->emojiPicker()
            ->parseMessageUrls()
            ->createChatAction()
            ->createGroupAction()
            ->clearChatAction()
            ->deleteChatAction()
            ->redirectToHomeAction()
            ->deleteMessageActions();
    }
}
