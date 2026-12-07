<?php

namespace Tests\Feature;

use App\Livewire\Chat;
use App\Models\User;
use App\Support\Receipts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Message;

class ChatFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function pair(): array
    {
        $andi = User::factory()->create(['name' => 'Andi']);
        $sari = User::factory()->create(['name' => 'Sari']);
        $message = $andi->sendMessageTo($sari, 'Ketemu jam tujuh ya');

        return [$andi, $sari, $message];
    }

    private function tickFor($andi, $message): string
    {
        $mine = $message->conversation->participant($andi);

        return Receipts::tick($message->fresh(), Receipts::state($message->conversation_id, $mine->getKey()));
    }

    public function test_ticks_go_from_sent_to_delivered_to_read(): void
    {
        [$andi, $sari, $message] = $this->pair();

        $this->assertSame('sent', $this->tickFor($andi, $message));

        $this->travel(1)->seconds();
        $this->actingAs($sari)->postJson('/receipts/delivered')->assertOk();
        $this->assertSame('delivered', $this->tickFor($andi, $message));

        $this->travel(1)->seconds();
        $message->conversation->markAsRead($sari);
        $this->assertSame('read', $this->tickFor($andi, $message));
    }

    public function test_a_push_acknowledgement_marks_the_message_delivered(): void
    {
        [$andi, $sari, $message] = $this->pair();
        $this->travel(1)->seconds();

        $this->postJson("/receipts/push/{$sari->id}/{$message->id}")->assertForbidden();
        $this->assertSame('sent', $this->tickFor($andi, $message));

        $url = URL::temporarySignedRoute('receipts.push', now()->addDay(), ['user' => $sari->id, 'message' => $message->id]);
        $this->postJson($url)->assertOk();
        $this->assertSame('delivered', $this->tickFor($andi, $message));
    }

    public function test_a_sticker_is_sent_as_its_own_attachment(): void
    {
        Storage::fake('public');
        [$andi, $sari, $message] = $this->pair();

        Livewire::actingAs($andi)->test(Chat::class, ['conversation' => $message->conversation_id])
            ->call('sendSticker', 'mantap')
            ->assertSee('stickers/mantap.svg');

        $attachment = Attachment::latest('id')->first();
        $this->assertEquals(['kind' => 'sticker', 'key' => 'mantap'], Receipts::meta($attachment));
        Storage::disk('public')->assertExists($attachment->file_path);
        $this->assertSame('Stiker Mantap', Receipts::preview($attachment->attachable));
    }

    public function test_unknown_stickers_are_rejected(): void
    {
        [$andi, $sari, $message] = $this->pair();

        Livewire::actingAs($andi)->test(Chat::class, ['conversation' => $message->conversation_id])
            ->call('sendSticker', '../../etc/passwd')
            ->assertStatus(422);
    }

    public function test_a_voice_note_is_stored_with_duration_and_waveform(): void
    {
        Storage::fake('public');
        [$andi, $sari, $message] = $this->pair();
        $ogg = UploadedFile::fake()->createWithContent('pesan-suara.ogg', "OggS\x00\x02".str_repeat("\x00", 20)."\x01vorbis".str_repeat("\x00", 64));

        Livewire::actingAs($andi)->test(Chat::class, ['conversation' => $message->conversation_id])
            ->set('voice', $ogg)
            ->call('sendVoice', 7, [10, 50, 100, 300, -4])
            ->assertHasNoErrors()
            ->assertSee('gz-voice');

        $attachment = Attachment::latest('id')->first();
        $meta = Receipts::meta($attachment);
        $this->assertSame('voice', $meta['kind']);
        $this->assertSame(7, $meta['duration']);
        $this->assertSame([10, 50, 100, 100, 0], $meta['peaks']);
        $this->assertStringStartsWith('audio/', $attachment->mime_type);
        $this->assertSame('Pesan suara (0:07)', Receipts::preview($attachment->attachable));
        $this->assertSame('mic', Receipts::icon($attachment->attachable));
    }

    public function test_a_non_audio_file_is_not_accepted_as_voice(): void
    {
        Storage::fake('public');
        [$andi, $sari, $message] = $this->pair();

        Livewire::actingAs($andi)->test(Chat::class, ['conversation' => $message->conversation_id])
            ->set('voice', UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'))
            ->call('sendVoice', 3, [])
            ->assertDispatched('wirechat-toast');

        $this->assertSame(0, Attachment::count());
    }

    public function test_unverified_users_are_sent_to_verify_their_email(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/chats')->assertRedirect('/verify-email');
    }

    public function test_delete_for_everyone_leaves_a_placeholder_for_both_sides(): void
    {
        [$andi, $sari, $message] = $this->pair();

        Livewire::actingAs($andi)->test(Chat::class, ['conversation' => $message->conversation_id])
            ->call('deleteForEveryone', encrypt($message->id))
            ->assertSee('Kamu menghapus pesan ini')
            ->assertDontSee('Ketemu jam tujuh ya');

        $fresh = Message::find($message->id);
        $this->assertNotNull($fresh->revoked_at);
        $this->assertNull($fresh->body);
        $this->assertSame('Pesan ini telah dihapus', Receipts::preview($fresh));
        $this->assertSame('blocked', Receipts::icon($fresh));

        Livewire::actingAs($sari)->test(Chat::class, ['conversation' => $message->conversation_id])
            ->assertSee('Pesan ini telah dihapus');
    }

    public function test_only_the_sender_can_delete_for_everyone(): void
    {
        [$andi, $sari, $message] = $this->pair();

        Livewire::actingAs($sari)->test(Chat::class, ['conversation' => $message->conversation_id])
            ->call('deleteForEveryone', encrypt($message->id))
            ->assertForbidden();

        $this->assertNull(Message::find($message->id)->revoked_at);
    }

    public function test_delete_for_me_hides_the_message_only_for_me(): void
    {
        [$andi, $sari, $message] = $this->pair();

        Livewire::actingAs($andi)->test(Chat::class, ['conversation' => $message->conversation_id])
            ->call('deleteForMe', encrypt($message->id))
            ->assertDontSee('Ketemu jam tujuh ya');

        Livewire::actingAs($sari)->test(Chat::class, ['conversation' => $message->conversation_id])
            ->assertSee('Ketemu jam tujuh ya');
    }
}
