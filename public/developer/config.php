<?php
declare(strict_types=1);

return [
    'index_url' => '/developer/index.php',
    'create_url' => '/developer/create.php',
    'title' => 'ဆောင်ရွက်သူအချက်အလက်',
    'english' => 'Developer Information',
    'create_button' => 'လုပ်ငန်းအသစ်ထည့်ရန်',
    'count_label' => 'ဆောင်ရွက်သူမှတ်တမ်း',
    'form_title' => 'ဆောင်ရွက်သူအချက်အလက် ဖြည့်သွင်းရန်',
    'search_placeholder' => 'လုပ်ငန်းကုဒ်၊ အမည်၊ ဆောင်ရွက်သည့်အဖွဲ့ဖြင့် ရှာရန်',
    'save' => 'ဆောင်ရွက်သူအချက်အလက် သိမ်းဆည်းရန်',
    'list_fields' => [
        ['name' => 'developer_name', 'label' => 'ဆောက်လုပ်သည့်အဖွဲ့အစည်း'],
        ['name' => 'developer_type', 'label' => 'ဆောင်ရွက်မှုပုံစံ'],
        ['name' => 'pic_name', 'label' => 'တာဝန်ခံအမည်'],
        ['name' => 'pic_phone', 'label' => 'တာဝန်ခံဖုန်း'],
        ['name' => 'pic_email', 'label' => 'တာဝန်ခံအီးမေး'],
    ],
    'fields' => [
        [
            'name' => 'developer_type',
            'label' => 'ဆောင်ရွက်မှုပုံစံ',
            'english' => 'Implementation Method / Type',
            'type' => 'select',
            'required' => true,
            'options' => [
                'NONE' => '--- NONE ---',
                'အစိုးရအဖွဲ့' => 'အစိုးရအဖွဲ့',
                'ပုဂ္ဂလိကကုမ္ပဏီ' => 'ပုဂ္ဂလိကကုမ္ပဏီ',
                'ကန်ထရိုက်တာ' => 'ကန်ထရိုက်တာ',
                'အခြား' => 'အခြား',
            ],
        ],
        [
            'name' => 'pic_name',
            'label' => 'တာဝန်ခံအမည်',
            'english' => 'Responsible Person Name',
            'type' => 'text',
        ],
        [
            'name' => 'pic_address',
            'label' => 'တာဝန်ခံလိပ်စာ',
            'english' => 'Responsible Person Address',
            'type' => 'text',
        ],
        [
            'name' => 'pic_phone',
            'label' => 'တာဝန်ခံဖုန်း',
            'english' => 'Responsible Person Phone',
            'type' => 'tel',
            'maxlength' => 30,
        ],
        [
            'name' => 'developer_name',
            'label' => 'ဆောက်လုပ်သည့်အဖွဲ့အစည်း',
            'english' => 'Construction Organization / Agency',
            'type' => 'text',
            'required' => true,
            'maxlength' => 255,
        ],
        [
            'name' => 'pic_position',
            'label' => 'တာဝန်ခံရာထူး',
            'english' => 'Responsible Person Position / Title',
            'type' => 'text',
        ],
        [
            'name' => 'pic_email',
            'label' => 'တာဝန်ခံအီးမေး',
            'english' => 'Responsible Person Email',
            'type' => 'email',
            'maxlength' => 190,
        ],
    ],
];
