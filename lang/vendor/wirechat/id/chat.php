<?php

return [

    /**-------------------------
     * Chat
     *------------------------*/
    'labels' => [

        'you_replied_to_yourself' => 'Anda membalas pesan Anda sendiri',
        'participant_replied_to_you' => ':sender membalas pesan Anda',
        'participant_replied_to_themself' => ':sender membalas pesan mereka sendiri',
        'participant_replied_other_participant' => ':sender membalas pesan :receiver',
        'you' => 'Anda',
        'user' => 'Pengguna',
        'replying_to' => 'Membalas :participant',
        'replying_to_yourself' => 'Membalas diri sendiri',
        'attachment' => 'Lampiran',
    ],

    'inputs' => [
        'message' => [
            'label' => 'Pesan',
            'placeholder' => 'Ketik pesan',
        ],
        'media' => [
            'label' => 'Media',
            'placeholder' => 'Media',
        ],
        'files' => [
            'label' => 'File',
            'placeholder' => 'File',
        ],
    ],

    'message_groups' => [
        'today' => 'Hari ini',
        'yesterday' => 'Kemarin',

    ],

    'actions' => [
        'open_group_info' => [
            'label' => 'Info Grup',
        ],
        'open_chat_info' => [
            'label' => 'Info Obrolan',
        ],
        'close_chat' => [
            'label' => 'Tutup Obrolan',
        ],
        'clear_chat' => [
            'label' => 'Hapus Riwayat Obrolan',
            'confirmation_message' => 'Apakah Anda yakin ingin menghapus riwayat obrolan? Ini hanya akan menghapus obrolan Anda dan tidak akan memengaruhi peserta lain.',
        ],
        'delete_chat' => [
            'label' => 'Hapus Obrolan',
            'confirmation_message' => 'Apakah Anda yakin ingin menghapus obrolan ini? Ini hanya akan menghapus obrolan dari sisi Anda dan tidak akan menghapusnya untuk peserta lain.',
        ],

        'delete_for_everyone' => [
            'label' => 'Hapus untuk semua orang',
            'confirmation_message' => 'Apakah Anda yakin?',
        ],
        'delete_for_me' => [
            'label' => 'Hapus untuk saya',
            'confirmation_message' => 'Apakah Anda yakin?',
        ],
        'reply' => [
            'label' => 'Balas',
        ],

        'exit_group' => [
            'label' => 'Keluar Grup',
            'confirmation_message' => 'Apakah Anda yakin ingin keluar dari grup ini?',
        ],
        'upload_file' => [
            'label' => 'File',
        ],
        'upload_media' => [
            'label' => 'Foto & Video',
        ],
    ],

    'messages' => [

        'cannot_exit_self_or_private_conversation' => 'Tidak dapat keluar dari obrolan pribadi atau obrolan sendiri',
        'owner_cannot_exit_conversation' => 'Pemilik tidak dapat keluar dari percakapan',
        'rate_limit' => 'Terlalu banyak percobaan! Harap perlambat',
        'conversation_not_found' => 'Percakapan tidak ditemukan.',
        'conversation_id_required' => 'ID percakapan diperlukan',
        'invalid_conversation_input' => 'Input percakapan tidak valid.',
    ],

    /**-------------------------
     * Info Component
     *------------------------*/

    'info' => [
        'heading' => [
            'label' => 'Info Obrolan',
        ],
        'actions' => [
            'delete_chat' => [
                'label' => 'Hapus Obrolan',
                'confirmation_message' => 'Apakah Anda yakin ingin menghapus obrolan ini? Ini hanya akan menghapus obrolan dari sisi Anda dan tidak akan menghapusnya untuk peserta lain.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Hanya percakapan pribadi dan sendiri yang diizinkan',
        ],

    ],

    /**-------------------------
     * Group Folder
     *------------------------*/

    'group' => [

        // Group info component
        'info' => [
            'heading' => [
                'label' => 'Info Grup',
            ],
            'labels' => [
                'members' => 'Anggota',
                'add_description' => 'Tambahkan deskripsi grup',
            ],
            'inputs' => [
                'name' => [
                    'label' => 'Nama grup',
                    'placeholder' => 'Masukkan Nama',
                ],
                'description' => [
                    'label' => 'Deskripsi',
                    'placeholder' => 'Opsional',
                ],
                'photo' => [
                    'label' => 'Foto',
                ],
            ],
            'actions' => [
                'delete_group' => [
                    'label' => 'Hapus Grup',
                    'confirmation_message' => 'Apakah Anda yakin ingin menghapus Grup ini?',
                    'helper_text' => 'Sebelum menghapus grup, Anda perlu menghapus semua anggota grup terlebih dahulu.',
                ],
                'add_members' => [
                    'label' => 'Tambah Anggota',
                ],
                'group_permissions' => [
                    'label' => 'Izin Grup',
                ],
                'exit_group' => [
                    'label' => 'Keluar Grup',
                    'confirmation_message' => 'Apakah Anda yakin ingin keluar dari Grup ini?',

                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Hanya percakapan grup yang diizinkan',
            ],
        ],
        // Members component
        'members' => [
            'heading' => [
                'label' => 'Anggota',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Cari',
                    'placeholder' => 'Cari Anggota',
                ],
            ],
            'labels' => [
                'members' => 'Anggota',
                'owner' => 'Pemilik',
                'admin' => 'Admin',
                'no_members_found' => 'Tidak ada anggota ditemukan',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Pesan ke Diri Sendiri',

                ],
                'send_message_to_member' => [
                    'label' => 'Pesan ke :member',

                ],
                'dismiss_admin' => [
                    'label' => 'Copot Sebagai Admin',
                    'confirmation_message' => 'Apakah Anda yakin ingin mencopot :member sebagai Admin?',
                ],
                'make_admin' => [
                    'label' => 'Jadikan Admin',
                    'confirmation_message' => 'Apakah Anda yakin ingin menjadikan :member sebagai Admin?',
                ],
                'remove_from_group' => [
                    'label' => 'Hapus',
                    'confirmation_message' => 'Apakah Anda yakin ingin menghapus :member dari Grup ini?',
                ],
                'load_more' => [
                    'label' => 'Muat lebih banyak',
                ],

            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Hanya percakapan grup yang diizinkan',
            ],
        ],
        // add-Members component
        'add_members' => [
            'heading' => [
                'label' => 'Tambah Anggota',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Cari',
                    'placeholder' => 'Cari',
                ],
            ],
            'labels' => [

            ],
            'actions' => [
                'save' => [
                    'label' => 'Simpan',

                ],

            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Hanya percakapan grup yang diizinkan',
                'members_limit_error' => 'Anggota tidak boleh melebihi :count',
                'member_already_exists' => 'Sudah ditambahkan ke grup',
            ],
        ],
        // permissions component
        'permissions' => [
            'heading' => [
                'label' => 'Izin',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Cari',
                    'placeholder' => 'Cari',
                ],
            ],
            'labels' => [
                'members_can' => 'Anggota dapat',

            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Edit Informasi Grup',
                    'helper_text' => 'Ini mencakup nama, ikon, dan deskripsi',
                ],
                'send_messages' => [
                    'label' => 'Kirim Pesan',
                ],
                'add_other_members' => [
                    'label' => 'Tambah Anggota Lain',
                ],

            ],
            'messages' => [
            ],
        ],

    ],

];