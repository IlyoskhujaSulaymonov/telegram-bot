<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Telegram\Bot\Laravel\Facades\Telegram;
use App\Models\UserTest;

class TelegramBotController extends Controller
{
    private $questions = [
        [
            'text' => "1-savol: So‘nggi 7 kun ichida sizni eng ko‘p nima charchatdi?",
            'options' => [
                "Bolalarimga ko‘p baqirib qo‘yganim",
                "Hech kim meni tushunmayotgandek his qilish",
                "Doimiy shoshilish va yetishmaslik hissi",
                "Ichimda yig‘lagim kelib, lekin sabab topolmaslik",
                "Hammasi joyida, faqat juda charchaganman"
            ]
        ],
        [
            'text' => "2-savol: Quyidagi jumlalardan qaysi biri sizga yaqinroq?",
            'options' => [
                "Yonimda erim bor, lekin o‘zimni yolg‘iz his qilaman",
                "E’tibor yo‘qligi janjalga aylanyapti",
                "Hamma narsani ichimga yutib chidab yuraman",
                "Xiyonatini unutolmayman",
                "Bu mavzu men uchun og‘riqli"
            ]
        ],
        [
            'text' => "3-savol: Agar ayol o‘zini ichki tomondan yopiq his qilsa, (yaʼni intim hayotda)bu ko‘pincha nimadan bo‘ladi deb o‘ylaysiz?",
            'options' => [
                "O‘tmishdagi og‘riqli tajribalar",
                "Er bilan sovuqlik",
                "O‘zini ayol sifatida yoqtirmaslik",
                "Charchoq va asabiylik",
                "Bu mavzuda o‘ylashni xohlamayman"
            ]
        ],
        [
            'text' => "4-savol: Pul haqida qaysi fikr sizda tez-tez keladi?",
            'options' => [
                "Pul keladi, lekin ushlanmaydi",
                "Harakat qilaman, baribir yetmaydi",
                "Pul uchun doimiy xavotirdaman",
                "Erim pul masalasida befarq",
                "Pul mavzusi meni qo‘rqitadi"
            ]
        ],
        [
            'text' => "5-savol: Agar bugun o‘zingizni 10 ballik shkalada baholasangiz:",
            'options' => [
                "1–3: O‘zimni yo‘qotgandekman",
                "4–5: Harakat bor, lekin ishonch yo‘q",
                "6–7: Tashqaridan kuchli, ichimda bo‘shliq",
                "8–9: O‘zimni tiklayapman",
                "10: O‘zim bilan aloqadaman"
            ]
        ],
        [
            'text' => "6-savol: Qaysi holatda ichingizda g‘azab tez chiqadi?",
            'options' => [
                "Bolalar gapimni eshitmaganda",
                "Erim beparvo bo‘lganda",
                "Pul yetmaganda",
                "O‘tmishni eslaganimda",
                "Hech kimga ayta olmaganimda"
            ]
        ],
        [
            'text' => "7-savol: Agar hozir sizga yengil va xavfsiz psixologik yordam bo‘lsa, nimani xohlardingiz?",
            'options' => [
                "Ichimni tushunib berishlarini",
                "G‘azabimni boshqarishni",
                "O‘zimni qayta his qilishni",
                "Munosabatlarni yumshatishni",
                "Hozircha faqat kuzatishni"
            ]
        ]
    ];

    public function handle(Request $request)
    {
        $update = Telegram::getWebhookUpdates();

        // Message bo'lsa
        if ($update->getMessage()) {
            $chatId = $update->getMessage()->getChat()->getId();
            $text = $update->getMessage()->getText();

            if ($text === '/start') {
                Telegram::sendMessage([
                    'chat_id' => $chatId,
                    'text' => "Assalomu alaykum!\nTestni boshlash uchun tugmani bosing 👇",
                    'reply_markup' => json_encode([
                        'inline_keyboard' => [
                            [
                                ['text' => '🧪 Testni boshlash', 'callback_data' => 'start_test']
                            ]
                        ]
                    ])
                ]);
            }
        }

        // Callback bo'lsa
        if ($update->getCallbackQuery()) {

            Telegram::answerCallbackQuery([
                'callback_query_id' => $update->getCallbackQuery()->getId()
            ]);



            $chatId = $update->getCallbackQuery()->getMessage()->getChat()->getId();
            $data = $update->getCallbackQuery()->getData();

            if ($data === 'start_test') {
                UserTest::updateOrCreate(
                    ['telegram_id' => $chatId],
                    ['current_question' => 0, 'answers' => json_encode([])]
                );

                // Callback xabarini o'chiramiz
                Telegram::deleteMessage([
                    'chat_id' => $chatId,
                    'message_id' => $update->getCallbackQuery()->getMessage()->getMessageId()
                ]);

                $this->sendQuestion($chatId, 0);
            } else {
                // Javobni saqlash
                $user = UserTest::firstOrCreate(
                    ['telegram_id' => $chatId],
                    ['current_question' => 0, 'answers' => json_encode([])]
                );

                $answers = json_decode($user->answers, true);
                $current = $user->current_question;

                // Javobni qo'shamiz
                $answers[$current] = $data;

                $current++;

                if ($current < count($this->questions)) {
                    // Eski savolni o'chiramiz
                    Telegram::deleteMessage([
                        'chat_id' => $chatId,
                        'message_id' => $update->getCallbackQuery()->getMessage()->getMessageId()
                    ]);

                    $user->update([
                        'answers' => json_encode($answers),
                        'current_question' => $current
                    ]);
                    $this->sendQuestion($chatId, $current);
                } else {
                    $user->update([
                        'answers' => json_encode($answers),
                        'current_question' => $current
                    ]);
                    Telegram::sendMessage([
                        'chat_id' => $chatId,
                        'text' => "Siz belgilagan javoblar shuni ko‘rsatadiki:

muammo bitta emas, ichingizda bir nechta bosim yig‘ilgan.

Ammo
bu holatdan chiqishning oddiy va real yo‘llaridan birini beraman.

1⃣ Oʻtiring va koʻzingizni yuming

Avvalo hozirgi holatingizni tan oling (mas: men rostdan asabiyman yoki..... )

2️⃣ Bitta qogʻoz olib oʻzingizni ichingizdagi muammolaringizni yozing
Yoqib yuboring

3️⃣ Ichingizdan ayting:
“Hozir men hozir shunman, men aslida ....... Ayolman deb oʻzingiz bilan kelishib oling"
                    ]);
                }
            }
        }
    }

    private function sendQuestion($chatId, $index)
    {
        $question = $this->questions[$index];

        $keyboard = [];
        foreach ($question['options'] as $key => $opt) {
            $keyboard[] = [[
                'text' => $opt,
                'callback_data' => "q{$index}_{$key}"
            ]];
        }

        Telegram::sendMessage([
            'chat_id' => $chatId,
            'text' => $question['text'],
            'reply_markup' => json_encode(['inline_keyboard' => $keyboard])
        ]);
    }
}
