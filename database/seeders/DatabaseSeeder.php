<?php

namespace Database\Seeders;

use App\Models\Achievement;
use App\Models\BankAccount;
use App\Models\Course;
use App\Models\GalleryAlbum;
use App\Models\Introduction;
use App\Models\Magazine;
use App\Models\Notice;
use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use App\Support\Media;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Seeds the site with the details from the "Darul Uloom at a glance" leaflet
 * (Maqsad-e-Mustafa, Aug 2026) and the 2025-26 annual report.
 * Safe to re-run: content tables are only filled when empty.
 */
class DatabaseSeeder extends Seeder
{
    private string $assets;

    public function run(): void
    {
        $this->assets = database_path('seeders/assets');

        $this->seedAdmin();
        $this->seedSettings();
        if (Course::count() === 0) {
            $this->seedCourses();
        }
        if (Achievement::count() === 0) {
            $this->seedAchievements();
        }
        if (Project::count() === 0) {
            $this->seedProjects();
        }
        if (Introduction::count() === 0) {
            $this->seedIntroductions();
        }
        if (BankAccount::count() === 0) {
            $this->seedBankAccounts();
        }
        if (GalleryAlbum::count() === 0) {
            $this->seedGallery();
        }
        if (Magazine::count() === 0) {
            $this->seedMagazines();
        }
        if (Notice::count() === 0) {
            $this->seedNotices();
        }
    }

    private function seedAdmin(): void
    {
        $email = strtolower(env('ADMIN_EMAIL', 'admin@darululoomamod.com'));
        if (User::where('email', $email)->exists()) {
            return;
        }
        $password = env('ADMIN_PASSWORD') ?: Str::password(14, symbols: false);
        User::create(['name' => 'Administrator', 'email' => $email, 'password' => $password]);
        $this->command?->warn("Admin login → {$email} / {$password}  (change it after first login)");
    }

    private function seedSettings(): void
    {
        $groups = [
            'site' => [
                'name_en' => 'Darul Uloom Hidayatul Islam & Education Waqf',
                'short_name' => 'Darul Uloom Hidayatul Islam',
                'name_ur' => 'دارالعلوم ہدایت الاسلام اینڈ ایجوکیشن وقف',
                'name_gu' => 'દારૂલ ઉલૂમ હિદાયતુલ ઇસ્લામ એન્ડ એજ્યુકેશન વકફ – આમોદ',
                'tagline' => 'Quranic & Islamic education with practical skills for life',
                'location' => 'Amod, Bharuch, Gujarat',
                'registration' => 'T.R. No. 0349 Bharuch',
                'established_year' => 2016,
                'logo' => $this->storeImage('logo.jpg', 'settings', 600),
                'hero_image' => $this->storeImage('campus-building.jpg', 'settings', 1920),
                'hero_title' => 'Serving the Deen and the community since 2016',
                'hero_subtitle' => 'Hifz, Alim, Qirat and Ifta alongside NIOS schooling and job-ready skill classes — in Amod, Bharuch.',
                'announcement' => 'Masjid construction is 90% complete — please remember us in your duas and support.',
            ],
            'contact' => [
                'address' => 'Taif Nagar, Amod–Achhod Road, At. Po. Ta. Amod, Dist. Bharuch, Gujarat, India – 392110',
                'phones' => [
                    ['label' => 'Office', 'number' => '(02641) 299072'],
                    ['label' => 'Mobile', 'number' => '+91 98987 85731'],
                    ['label' => 'Mobile', 'number' => '+91 78660 09292'],
                    ['label' => 'Mobile', 'number' => '+91 97376 61053'],
                ],
                'email' => 'darululoomhidayatulislamamod@gmail.com',
                'whatsapp' => '+919898785731',
                'map_embed_url' => 'https://www.google.com/maps?q=Amod+Achhod+Road+Amod+Bharuch+Gujarat&output=embed',
                'office_hours' => [
                    ['days' => 'Saturday – Thursday', 'time' => '9:00 AM – 5:00 PM'],
                    ['days' => 'Friday', 'time' => 'Closed'],
                ],
            ],
            'about' => [
                'heading' => 'Ten years of khidmat in Amod',
                'summary' => 'Founded in 2016, Darul Uloom Hidayatul Islam combines a complete Deeni syllabus with schooling and vocational training, so that every student leaves with knowledge of the Deen and a way to earn an honest living.',
                'description' => "Darul Uloom Hidayatul Islam & Education Waqf was established in 2016 on the Amod–Achhod Road in Amod, District Bharuch, Gujarat.\n\nToday 290 students study here. The Deeni department offers Hifz-e-Quran, the Alim course, Qirat, Ifta and an Imamat course for Huffaz, while the Jamiat Open School prepares students for NIOS board examinations. Alongside, seven skill classes — tailoring, computers, mobile repairing, driving, electrician work, spoken English and book binding — give students practical skills.\n\nBy the grace of Allah, 98 Huffaz, 23 Qurra and 16 Muftis have graduated so far, along with Ulama who now serve masajid and madaris across the region. The institution also publishes the Gujarati magazine \"Maqsad-e-Mustafa ﷺ\".",
                'mission' => 'To nurture students with sound knowledge of the Quran and Sunnah, good character and practical skills, so they can serve the Deen and support their families.',
                'vision' => 'A complete campus for the community — masjid, madrasa, school and hospital — built on sincerity and the support of well-wishers.',
                'values' => ['Ikhlas (sincerity)', 'Adab & discipline', 'Quranic excellence', 'Self-reliance through skills', 'Service to the community'],
            ],
            'stats' => [
                'items' => [
                    ['label' => 'Students', 'label_local' => 'કુલ વિદ્યાર્થીઓ', 'value' => 290, 'suffix' => ''],
                    ['label' => 'Years of service', 'label_local' => 'વર્ષથી કાર્યરત', 'value' => 10, 'suffix' => ''],
                    ['label' => 'Courses & classes', 'label_local' => 'કોર્ષ અને ક્લાસ', 'value' => 14, 'suffix' => ''],
                    ['label' => 'Graduates', 'label_local' => 'ફારિગ તલબા', 'value' => 137, 'suffix' => '+'],
                ],
            ],
            'social' => ['youtube' => null, 'facebook' => null, 'instagram' => null],
            'donation' => [
                'intro' => 'Your Zakat, Sadqa and Lillah support the education, food and lodging of 290 students and the ongoing construction of the masjid and madrasa.',
                'appeal' => 'The masjid is 90% complete and work on the new madrasa building has begun. Construction of a school and a hospital will begin soon, InshaAllah. We request your duas and support — JazakumAllahu Khayran.',
                'purposes' => ['General Donation', 'Zakat', 'Sadqa', 'Lillah', 'Student Sponsorship', 'Masjid Construction', 'Madrasa Building', 'School & Hospital Project'],
                'upi_id' => null,
                'upi_qr' => null,
                'tax_note' => 'Please share your PAN if you need a donation receipt for tax purposes.',
            ],
        ];

        foreach ($groups as $key => $value) {
            if (! Setting::where('key', $key)->exists()) {
                Setting::create(['key' => $key, 'value' => $value]);
            }
        }
    }

    private function seedCourses(): void
    {
        $deeni = [
            ['Hifz-e-Quran', 'હિફ્ઝે કુરઆન', 'book-open', 'Complete memorisation of the Holy Quran with correct Tajweed under experienced Huffaz, with daily sabaq, sabqi and dor revision.', '3 – 4 years', 'Boys who can read Nazira Quran'],
            ['Alim Course', 'આલિમ ક્લાસ', 'graduation-cap', 'The full Dars-e-Nizami syllabus: Arabic language and grammar, Tafseer, Hadith, Fiqh, Usool and Aqaid, leading to the Alim degree.', '8 years', 'After primary schooling'],
            ['Qari Course', 'કારી ક્લાસ', 'mic', 'Advanced Tajweed and Qira\'at — articulation (makharij), rules of recitation and recitation styles — for Huffaz and Ulama.', '1 – 2 years', 'Huffaz and Alim students'],
            ['Ifta Course', 'ઇફ્તા ક્લાસ', 'scale', 'Specialisation in Islamic jurisprudence for graduates: researching rulings, studying classical fatawa and writing answers under senior Muftis.', '2 years', 'Graduated Ulama'],
            ['Imamat Course for Huffaz', 'હાફિઝ તલબાએ કિરામ માટે ઇમામત ક્લાસ', 'landmark', 'Prepares Huffaz to lead salah, deliver khutbah and take responsibility for a masjid — masa\'il of salah, Taraweeh and community guidance.', '1 year', 'Huffaz-e-Quran'],
            ['Jamiat Open School (NIOS)', 'જમીઅત ઓપન સ્કૂલ (NIOS Board)', 'school', 'Secondary and senior-secondary education through the NIOS board, studied alongside the Deeni courses so students also earn a recognised certificate.', 'Std 10 & 12', 'Enrolled students'],
            ['Khanqah in Ramadan', 'રમઝાનમાં ખાનકાહની વ્યવસ્થા', 'moon', 'A spiritual retreat during Ramadan — I\'tikaf, dhikr, Quran recitation and islahi talks — open to students and the community.', 'Last 10 days of Ramadan', 'Open to all'],
        ];
        $skill = [
            ['Sewing Class', 'સીવણ ક્લાસ (જેન્ટ્સ અને લેડીઝ)', 'scissors', 'Practical tailoring for gents and ladies — measurement, cutting, stitching and finishing on modern machines.', 'Gents & Ladies'],
            ['Computer Class', 'કમ્પ્યુટર ક્લાસ', 'monitor', 'Computer basics, typing, MS Office, internet and email skills that help in any office job.', null],
            ['Mobile Repairing', 'મોબાઇલ રિપેરિંગ ક્લાસ', 'smartphone', 'Hands-on training in diagnosing and repairing smartphones — hardware faults, charging, display and software flashing.', null],
            ['Four-Wheel Driving', 'ફોર-વ્હીલ ડ્રાઇવિંગ ક્લાસ', 'car', 'Driving lessons with theory of traffic rules, preparing students for a licence and a livelihood as drivers.', null],
            ['Electrician (Light Fitting)', 'ઇલેક્ટ્રિશિયન (લાઇટ ફિટિંગ) ક્લાસ', 'zap', 'House wiring, light and fan fitting, switchboards and electrical safety.', null],
            ['English Speaking', 'ઇંગ્લિશ સ્પીકિંગ ક્લાસ', 'languages', 'Spoken English with everyday vocabulary, grammar and conversation practice to build confidence.', null],
            ['Book Binding', 'બૂક બાયન્ડિંગ ક્લાસ', 'book', 'Traditional binding and repair of books — a valuable skill for libraries, madaris and small businesses.', null],
        ];

        foreach ($deeni as $i => [$title, $local, $icon, $summary, $duration, $eligibility]) {
            Course::create(['category' => 'deeni', 'title' => $title, 'title_local' => $local, 'slug' => Str::slug($title),
                'icon' => $icon, 'summary' => $summary, 'duration' => $duration, 'eligibility' => $eligibility,
                'is_active' => true, 'sort_order' => $i + 1]);
        }
        foreach ($skill as $i => [$title, $local, $icon, $summary, $audience]) {
            Course::create(['category' => 'skill', 'title' => $title, 'title_local' => $local, 'slug' => Str::slug($title),
                'icon' => $icon, 'summary' => $summary, 'audience' => $audience, 'is_active' => true, 'sort_order' => $i + 1]);
        }
    }

    private function seedAchievements(): void
    {
        $rows = [
            ['Huffaz-e-Quran', 'હાફિઝે કુરઆન', 98, 'book-open'],
            ['Ulama-e-Deen', 'આલિમે દીન', null, 'graduation-cap'],
            ['Qurra-e-Quran', 'કારીએ કુરઆન', 23, 'mic'],
            ['Muftiyan-e-Kiram', 'મુફ્તિયાને કિરામ', 16, 'scale'],
        ];
        foreach ($rows as $i => [$title, $local, $count, $icon]) {
            Achievement::create(['title' => $title, 'title_local' => $local, 'count' => $count, 'icon' => $icon,
                'is_active' => true, 'sort_order' => $i + 1]);
        }
    }

    private function seedProjects(): void
    {
        $rows = [
            ['Masjid construction', 'મસ્જિદનું બાંધકામ', 'The new masjid is 90% complete, Alhamdulillah. Finishing work remains.', 90, 'ongoing'],
            ['New madrasa building', 'નવી મદ્રસાની બિલ્ડિંગ', 'Construction of the new madrasa building has started.', 0, 'ongoing'],
            ['School', 'સ્કૂલ', 'Construction of a school will begin soon, InshaAllah.', 0, 'planned'],
            ['Hospital', 'હોસ્પિટલ', 'Construction of a hospital will begin soon, InshaAllah.', 0, 'planned'],
        ];
        foreach ($rows as $i => [$title, $local, $desc, $progress, $status]) {
            Project::create(['title' => $title, 'title_local' => $local, 'description' => $desc, 'progress' => $progress,
                'status' => $status, 'is_active' => true, 'sort_order' => $i + 1]);
        }
    }

    private function seedIntroductions(): void
    {
        $rows = [
            ['english', 'English', 'English', 'ltr', 'Welcome to Darul Uloom Hidayatul Islam',
                "Darul Uloom Hidayatul Islam & Education Waqf, Amod (District Bharuch, Gujarat) was established in 2016. For ten years it has served the community through Quranic and Islamic education — Hifz, Alim, Qirat and Ifta — together with the NIOS open school and practical skill classes such as tailoring, computers, mobile repairing, driving and spoken English.\n\nToday 290 students study here, and by the grace of Allah 98 Huffaz, 23 Qurra and 16 Muftis have graduated so far."],
            ['gujarati', 'Gujarati', 'ગુજરાતી', 'ltr', 'દારૂલ ઉલૂમ હિદાયતુલ ઇસ્લામમાં આપનું સ્વાગત છે',
                "દારૂલ ઉલૂમ હિદાયતુલ ઇસ્લામ એન્ડ એજ્યુકેશન વકફ, આમોદ (જી. ભરૂચ)ની સ્થાપના ૨૦૧૬માં થઈ હતી. છેલ્લા ૧૦ વર્ષથી સંસ્થા હિફ્ઝે કુરઆન, આલિમ, કારી અને ઇફ્તા જેવા દીની કોર્ષ સાથે NIOS ઓપન સ્કૂલ અને સીવણ, કમ્પ્યુટર, મોબાઇલ રિપેરિંગ, ડ્રાઇવિંગ તથા ઇંગ્લિશ સ્પીકિંગ જેવા હુન્નરના ક્લાસ દ્વારા કોમની ખિદમત કરી રહી છે.\n\nહાલમાં ૨૯૦ વિદ્યાર્થીઓ અભ્યાસ કરે છે અને અલ્લાહના ફઝલથી અત્યાર સુધી ૯૮ હાફિઝ, ૨૩ કારી અને ૧૬ મુફ્તી ફારિગ થયા છે."],
            ['urdu', 'Urdu', 'اردو', 'rtl', 'دارالعلوم ہدایت الاسلام میں خوش آمدید',
                "دارالعلوم ہدایت الاسلام اینڈ ایجوکیشن وقف، آمود (ضلع بھروچ، گجرات) کا قیام ۲۰۱۶ء میں عمل میں آیا۔ گزشتہ دس برسوں سے یہ ادارہ حفظِ قرآن، عالمیت، قراءت اور افتاء کے ساتھ ساتھ این آئی او ایس اوپن اسکول اور سلائی، کمپیوٹر، موبائل ریپیرنگ، ڈرائیونگ اور انگریزی بول چال جیسے ہنر کے کورسز کے ذریعے قوم کی خدمت کر رہا ہے۔\n\nاس وقت یہاں ۲۹۰ طلبہ زیرِ تعلیم ہیں، اور اللہ کے فضل سے اب تک ۹۸ حفاظ، ۲۳ قراء اور ۱۶ مفتیانِ کرام فارغ ہو چکے ہیں۔"],
            ['arabic', 'Arabic', 'العربية', 'rtl', 'مرحبًا بكم في دار العلوم هداية الإسلام',
                "تأسست دار العلوم هداية الإسلام ووقف التعليم في آمود (مديرية بهروچ، ولاية غجرات، الهند) عام ٢٠١٦م. ومنذ عشر سنوات تخدم المجتمع بتعليم القرآن الكريم والعلوم الشرعية: تحفيظ القرآن، والعالمية، والقراءات، والإفتاء، إلى جانب المدرسة المفتوحة (NIOS) ودورات مهنية كالخياطة والحاسوب وصيانة الجوال وقيادة السيارات والمحادثة الإنجليزية.\n\nيدرس فيها اليوم ٢٩٠ طالبًا، وقد تخرّج منها بفضل الله ٩٨ حافظًا و٢٣ قارئًا و١٦ مفتيًا."],
            ['hindi', 'Hindi', 'हिन्दी', 'ltr', 'दारुल उलूम हिदायतुल इस्लाम में आपका स्वागत है',
                "दारुल उलूम हिदायतुल इस्लाम एंड एजुकेशन वक़्फ़, आमोद (ज़िला भरूच, गुजरात) की स्थापना 2016 में हुई। पिछले दस वर्षों से संस्था हिफ़्ज़-ए-क़ुरआन, आलिम, क़ारी और इफ़्ता जैसे दीनी कोर्स के साथ NIOS ओपन स्कूल और सिलाई, कंप्यूटर, मोबाइल रिपेयरिंग, ड्राइविंग तथा इंग्लिश स्पीकिंग जैसे हुनर के क्लास के ज़रिए समाज की सेवा कर रही है।\n\nअभी यहाँ 290 विद्यार्थी पढ़ते हैं, और अल्लाह के फ़ज़्ल से अब तक 98 हाफ़िज़, 23 क़ारी और 16 मुफ़्ती फ़ारिग़ हो चुके हैं।"],
        ];
        foreach ($rows as $i => [$code, $name, $native, $dir, $title, $content]) {
            Introduction::create(['language' => $code, 'language_name' => $name, 'native_name' => $native, 'direction' => $dir,
                'title' => $title, 'content' => $content, 'is_visible' => true, 'sort_order' => $i + 1]);
        }
    }

    private function seedBankAccounts(): void
    {
        BankAccount::create(['bank_name' => 'Bank of Baroda', 'branch' => 'Station Road, Amod', 'account_name' => 'Darool Uloom Hidayatul Islam',
            'account_number' => '16710100020871', 'ifsc' => 'BARB0AMODXX', 'micr' => '392012501', 'swift' => 'BARBINBBGNF',
            'note' => 'The fifth character of the IFSC is zero (0).', 'is_active' => true, 'sort_order' => 1]);
        BankAccount::create(['bank_name' => 'Axis Bank', 'branch' => 'Bharuch', 'account_name' => 'Darool Uloom Hidayatul Islam',
            'account_number' => '9210100016770626', 'ifsc' => 'UTIB0001948', 'micr' => '392211002', 'swift' => 'AXISINBB468',
            'note' => 'The fifth character of the IFSC is zero (0).', 'is_active' => true, 'sort_order' => 2]);
    }

    private function seedGallery(): void
    {
        // Sample photos from the old site — replace with real campus photos from the admin panel.
        $albums = [
            ['Campus & Masjid', 'campus', 'The Darul Uloom campus on the Amod–Achhod Road.', ['campus-building.jpg'], true],
            ['Computer Class', 'skill', 'Students learning computer basics, typing and MS Office.', ['computer1.jpg', 'computer2.jpg', 'computer3.jpg'], true],
            ['Sewing Class', 'skill', 'Tailoring classes for gents and ladies.', ['tailoring1.jpg', 'tailoring2.jpg'], true],
            ['Four-Wheel Driving Class', 'skill', 'Driving lessons and traffic-rule training.', ['driving1.png', 'driving2.jpg'], false],
            ['English Speaking Class', 'skill', 'Spoken English practice sessions.', ['english1.jpg', 'english2.jpg'], false],
        ];
        foreach ($albums as $i => [$title, $cat, $desc, $files, $featured]) {
            $album = GalleryAlbum::create(['title' => $title, 'slug' => Str::slug($title), 'category' => $cat,
                'description' => $desc, 'is_published' => true, 'is_featured' => $featured, 'sort_order' => $i + 1]);
            foreach ($files as $j => $file) {
                $stored = Media::storeImage($this->upload($file), "gallery/{$album->id}", 1920, 640);
                $album->images()->create($stored + ['sort_order' => $j + 1]);
            }
        }
    }

    private function seedMagazines(): void
    {
        $pdf = collect(glob($this->assets.'/magazine-pdf-*.pdf'))->first();
        $thumb = collect(glob($this->assets.'/magazine-thumbnail-*.jpg'))->first();
        Magazine::create([
            'title' => 'Maqsad-e-Mustafa ﷺ — Annual Report 2025-26',
            'issue_no' => 9,
            'issue_month' => '2026-01-01',
            'language' => 'gujarati',
            'description' => 'Monthly Gujarati magazine published by Darul Uloom Hidayatul Islam, Amod. Issue 9 carries the annual report for 2025-26.',
            'thumbnail' => $thumb ? $this->storeImage(basename($thumb), 'magazines', 1000) : null,
            'pdf_path' => $pdf ? Media::storeFile($this->upload(basename($pdf)), 'magazines/pdf') : null,
            'is_published' => true,
        ]);
    }

    private function seedNotices(): void
    {
        Notice::create(['title' => 'Darul Uloom at a glance — Maqsad-e-Mustafa, August 2026',
            'body' => '290 students, 7 Deeni courses, 7 skill classes, 98 Huffaz, 23 Qurra and 16 Muftis graduated. Masjid 90% complete; new madrasa building under construction; school and hospital to begin soon, InshaAllah.',
            'image' => $this->storeImage('leaflet-at-a-glance.jpg', 'notices', 1400),
            'is_pinned' => true, 'is_active' => true]);
        Notice::create(['title' => 'Admissions open', 'body' => 'Admission enquiries for Hifz, Alim and the skill classes are open. Fill the online form and our office will contact you.',
            'link_url' => '/admission', 'is_active' => true]);
    }

    // ------------------------------------------------------------------ files

    private function upload(string $file): UploadedFile
    {
        // Copy first so the seed asset itself is never moved or deleted
        $tmp = tempnam(sys_get_temp_dir(), 'seed');
        copy($this->assets.'/'.$file, $tmp);

        return new UploadedFile($tmp, $file, null, null, true);
    }

    private function storeImage(string $file, string $folder, int $maxWidth): ?string
    {
        if (! is_file($this->assets.'/'.$file)) {
            return null;
        }
        Storage::disk('public')->makeDirectory($folder);

        return Media::storeImage($this->upload($file), $folder, $maxWidth)['path'];
    }
}
