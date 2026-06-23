<?php

namespace App\Support;

class LanguagePreference
{
    public const SESSION_KEY = 'aaranya.language';

    public const LOCALE_SESSION_KEY = 'language';

    public const LOCALE_MAP = [
        'EN' => 'en',
        'HI' => 'hi',
        'TA' => 'ta',
        'TE' => 'te',
        'KN' => 'kn',
        'ML' => 'ml',
        'BN' => 'bn',
        'MR' => 'mr',
    ];

    public static function options(): array
    {
        return [
            'EN' => [
                'label' => 'English',
                'native' => 'English',
                'code' => 'EN',
                'notice_heading' => 'Convenience translations',
                'notice_text' => 'Translations are provided for convenience. The English version remains the official version.',
            ],
            'HI' => [
                'label' => 'Hindi',
                'native' => 'हिन्दी',
                'code' => 'HI',
                'notice_heading' => 'सुविधा के लिए अनुवाद',
                'notice_text' => 'अनुवाद केवल सुविधा के लिए दिए गए हैं। अंग्रेज़ी संस्करण ही आधिकारिक संस्करण रहेगा।',
            ],
            'TA' => [
                'label' => 'Tamil',
                'native' => 'தமிழ்',
                'code' => 'TA',
                'notice_heading' => 'வசதிக்கான மொழிபெயர்ப்புகள்',
                'notice_text' => 'மொழிபெயர்ப்புகள் வசதிக்காக வழங்கப்படுகின்றன. ஆங்கில பதிப்பே அதிகாரப்பூர்வ பதிப்பாக இருக்கும்.',
            ],
            'TE' => [
                'label' => 'Telugu',
                'native' => 'తెలుగు',
                'code' => 'TE',
                'notice_heading' => 'సౌకర్యార్థం అనువాదాలు',
                'notice_text' => 'అనువాదాలు సౌకర్యం కోసం అందించబడుతున్నాయి. ఆంగ్ల వెర్షన్ అధికారిక వెర్షన్‌గా ఉంటుంది.',
            ],
            'KN' => [
                'label' => 'Kannada',
                'native' => 'ಕನ್ನಡ',
                'code' => 'KN',
                'notice_heading' => 'ಸೌಲಭ್ಯಕ್ಕಾಗಿ ಅನುವಾದಗಳು',
                'notice_text' => 'ಅನುವಾದಗಳನ್ನು ಸೌಲಭ್ಯಕ್ಕಾಗಿ ನೀಡಲಾಗಿದೆ. ಇಂಗ್ಲಿಷ್ ಆವೃತ್ತಿಯೇ ಅಧಿಕೃತ ಆವೃತ್ತಿಯಾಗಿರುತ್ತದೆ.',
            ],
            'ML' => [
                'label' => 'Malayalam',
                'native' => 'മലയാളം',
                'code' => 'ML',
                'notice_heading' => 'സൗകര്യത്തിനായുള്ള വിവർത്തനങ്ങൾ',
                'notice_text' => 'വിവർത്തനങ്ങൾ സൗകര്യത്തിനായി നൽകുന്നു. ഇംഗ്ലീഷ് പതിപ്പാണ് ഔദ്യോഗിക പതിപ്പ്.',
            ],
            'BN' => [
                'label' => 'Bengali',
                'native' => 'বাংলা',
                'code' => 'BN',
                'notice_heading' => 'সুবিধার জন্য অনুবাদ',
                'notice_text' => 'অনুবাদগুলি সুবিধার জন্য দেওয়া হয়েছে। ইংরেজি সংস্করণটিই অফিসিয়াল সংস্করণ থাকবে।',
            ],
            'MR' => [
                'label' => 'Marathi',
                'native' => 'मराठी',
                'code' => 'MR',
                'notice_heading' => 'सोयीसाठी भाषांतर',
                'notice_text' => 'भाषांतरे केवळ सोयीसाठी दिली आहेत. इंग्रजी आवृत्तीच अधिकृत आवृत्ती राहील।',
            ],
        ];
    }

    public static function current(): string
    {
        $language = strtoupper((string) session(static::SESSION_KEY, 'EN'));

        return array_key_exists($language, static::options()) ? $language : 'EN';
    }

    public static function set(string $language): string
    {
        $language = strtoupper($language);
        $language = array_key_exists($language, static::options()) ? $language : 'EN';

        session()->put(static::SESSION_KEY, $language);
        session()->put(static::LOCALE_SESSION_KEY, static::localeFor($language));

        return $language;
    }

    public static function locale(): string
    {
        $language = strtoupper((string) session(static::SESSION_KEY, 'EN'));

        if (! array_key_exists($language, static::options())) {
            $language = 'EN';
        }

        return static::localeFor($language);
    }

    public static function localeFor(string $language): string
    {
        $language = strtoupper($language);

        return static::LOCALE_MAP[$language] ?? 'en';
    }
}
