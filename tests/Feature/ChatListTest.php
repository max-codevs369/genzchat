<?php

namespace Tests\Feature;

use App\Livewire\Chats;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ChatListTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_message_updates_the_row_without_replacing_it(): void
    {
        $ana = User::factory()->create(['name' => 'Ana']);
        $bima = User::factory()->create(['name' => 'Bima']);
        $conversation = $bima->sendMessageTo($ana, 'pesan pertama')->conversation;

        $list = Livewire::actingAs($ana)->test(Chats::class)
            ->assertSee('pesan pertama')
            ->assertSeeHtml('wire:key="conversation-em-'.$conversation->id.'"')
            ->assertSeeHtml('wire:key="chatslist-avatar-'.$conversation->id.'"');

        $bima->sendMessageTo($ana, 'pesan kedua');

        $list->call('refreshComponent', [])
            ->assertSee('pesan kedua')
            ->assertSeeHtml('wire:key="conversation-em-'.$conversation->id.'"')
            ->assertSeeHtml('wire:key="chatslist-avatar-'.$conversation->id.'"');
    }
}
