<?php

namespace Tests\Feature;

use App\Livewire\Chats;
use App\Livewire\GroupMembers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;
use Wirechat\Wirechat\Facades\Wirechat;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    private function people(): array
    {
        $andi = User::factory()->create(['name' => 'Andi Pratama']);
        $sari = User::factory()->create(['name' => 'Sari Wulandari']);
        $budi = User::factory()->create(['name' => 'budi santoso']);
        User::factory()->unverified()->create(['name' => 'Andini Belum Verifikasi']);

        return [$andi, $sari, $budi];
    }

    public function test_finding_people_ignores_letter_case(): void
    {
        [$andi, , $budi] = $this->people();
        $this->actingAs($andi);
        $panel = Wirechat::getPanel('chats');

        foreach (['andi', 'ANDI', 'aNdI', 'pratama'] as $query) {
            $this->assertSame(['Andi Pratama'], collect($panel->searchUsers($query)->resolve())->pluck('wirechat_name')->all(), $query);
        }

        $this->assertSame(['budi santoso'], collect($panel->searchUsers('BUDI SANTOSO')->resolve())->pluck('wirechat_name')->all());
        $this->assertSame([], collect($panel->searchUsers('100%')->resolve())->all());
        $this->assertSame([], collect($panel->searchUsers('_')->resolve())->all());
    }

    public function test_chat_list_search_ignores_letter_case(): void
    {
        [$andi, $sari, $budi] = $this->people();
        $andi->sendMessageTo($sari, 'hai');
        $andi->sendMessageTo($budi, 'bro');
        $group = $andi->createGroup('Tim Kampus', 'Tugas Akhir');

        foreach (['sari' => 'Sari Wulandari', 'SARI' => 'Sari Wulandari', 'Budi' => 'budi santoso', 'tim KAMPUS' => 'Tim Kampus', 'tugas akhir' => 'Tim Kampus'] as $query => $expected) {
            Livewire::actingAs($andi)->test(Chats::class)
                ->set('search', $query)
                ->assertSee($expected);
        }

        Livewire::actingAs($andi)->test(Chats::class)
            ->set('search', 'SARI')
            ->assertDontSee('budi santoso')
            ->assertDontSee('Tim Kampus');
    }

    public function test_group_member_search_ignores_letter_case(): void
    {
        [$andi, $sari, $budi] = $this->people();
        $group = $andi->createGroup('Tim Kampus');
        $group->addParticipant($sari);
        $group->addParticipant($budi);

        Livewire::actingAs($andi)->test(GroupMembers::class, ['conversation' => $group])
            ->set('search', 'BUDI')
            ->assertSee('budi santoso')
            ->assertDontSee('Sari Wulandari');

        Livewire::actingAs($andi)->test(GroupMembers::class, ['conversation' => $group])
            ->set('search', 'wulan')
            ->assertSee('Sari Wulandari')
            ->assertDontSee('budi santoso');
    }
}
