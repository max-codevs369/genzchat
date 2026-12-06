<?php

namespace App\Providers\Wirechat;

use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelProvider;
use Wirechat\Wirechat\Support\Enums\UnreadIndicatorType;

class ChatsPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('chats')
            ->path('chats')
            ->middleware(['web', 'auth', 'verified'])
            ->default()
            ->layout('layouts.chat')
            ->favicon(asset('favicon.ico'))
            ->colors([
                'primary' => [500 => '#3390ec'],
                'gray' => [50 => '#f7f9fb', 100 => '#f1f4f7', 200 => '#e4e9ee'],
                'dark' => [700 => '#2b3a4a', 800 => '#202b36', 900 => '#17212b'],
            ])
            ->heading('Chat')
            ->chatsSearch()
            ->unreadIndicator(type: UnreadIndicatorType::Count)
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
