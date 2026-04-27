<?php

declare(strict_types=1);

namespace AtoBeach\Rates;

enum Currency: string
{
    case AED = 'AED';
    case AFN = 'AFN';
    case ALL = 'ALL';
    case AMD = 'AMD';
    case ANG = 'ANG';
    case AOA = 'AOA';
    case ARS = 'ARS';
    case AUD = 'AUD';
    case AWG = 'AWG';
    case AZN = 'AZN';
    case BAM = 'BAM';
    case BBD = 'BBD';
    case BDT = 'BDT';
    case BGN = 'BGN';
    case BHD = 'BHD';
    case BIF = 'BIF';
    case BMD = 'BMD';
    case BND = 'BND';
    case BOB = 'BOB';
    case BRL = 'BRL';
    case BSD = 'BSD';
    case BTN = 'BTN';
    case BWP = 'BWP';
    case BYN = 'BYN';
    case BZD = 'BZD';
    case CAD = 'CAD';
    case CDF = 'CDF';
    case CHF = 'CHF';
    case CLP = 'CLP';
    case CNY = 'CNY';
    case COP = 'COP';
    case CRC = 'CRC';
    case CUP = 'CUP';
    case CVE = 'CVE';
    case CZK = 'CZK';
    case DJF = 'DJF';
    case DKK = 'DKK';
    case DOP = 'DOP';
    case DZD = 'DZD';
    case EGP = 'EGP';
    case ERN = 'ERN';
    case ETB = 'ETB';
    case EUR = 'EUR';
    case FJD = 'FJD';
    case FKP = 'FKP';
    case GBP = 'GBP';
    case GEL = 'GEL';
    case GHS = 'GHS';
    case GIP = 'GIP';
    case GMD = 'GMD';
    case GNF = 'GNF';
    case GTQ = 'GTQ';
    case GYD = 'GYD';
    case HKD = 'HKD';
    case HNL = 'HNL';
    case HTG = 'HTG';
    case HUF = 'HUF';
    case IDR = 'IDR';
    case ILS = 'ILS';
    case INR = 'INR';
    case IQD = 'IQD';
    case IRR = 'IRR';
    case ISK = 'ISK';
    case JMD = 'JMD';
    case JOD = 'JOD';
    case JPY = 'JPY';
    case KES = 'KES';
    case KGS = 'KGS';
    case KHR = 'KHR';
    case KMF = 'KMF';
    case KPW = 'KPW';
    case KRW = 'KRW';
    case KWD = 'KWD';
    case KYD = 'KYD';
    case KZT = 'KZT';
    case LAK = 'LAK';
    case LBP = 'LBP';
    case LKR = 'LKR';
    case LRD = 'LRD';
    case LSL = 'LSL';
    case LYD = 'LYD';
    case MAD = 'MAD';
    case MDL = 'MDL';
    case MGA = 'MGA';
    case MKD = 'MKD';
    case MMK = 'MMK';
    case MNT = 'MNT';
    case MOP = 'MOP';
    case MRU = 'MRU';
    case MUR = 'MUR';
    case MVR = 'MVR';
    case MWK = 'MWK';
    case MXN = 'MXN';
    case MYR = 'MYR';
    case MZN = 'MZN';
    case NAD = 'NAD';
    case NGN = 'NGN';
    case NIO = 'NIO';
    case NOK = 'NOK';
    case NPR = 'NPR';
    case NZD = 'NZD';
    case OMR = 'OMR';
    case PAB = 'PAB';
    case PEN = 'PEN';
    case PGK = 'PGK';
    case PHP = 'PHP';
    case PKR = 'PKR';
    case PLN = 'PLN';
    case PYG = 'PYG';
    case QAR = 'QAR';
    case RON = 'RON';
    case RSD = 'RSD';
    case RUB = 'RUB';
    case RWF = 'RWF';
    case SAR = 'SAR';
    case SBD = 'SBD';
    case SCR = 'SCR';
    case SDG = 'SDG';
    case SEK = 'SEK';
    case SGD = 'SGD';
    case SHP = 'SHP';
    case SLE = 'SLE';
    case SOS = 'SOS';
    case SRD = 'SRD';
    case SSP = 'SSP';
    case STN = 'STN';
    case SVC = 'SVC';
    case SYP = 'SYP';
    case SZL = 'SZL';
    case THB = 'THB';
    case TJS = 'TJS';
    case TMT = 'TMT';
    case TND = 'TND';
    case TOP = 'TOP';
    case TRY = 'TRY';
    case TTD = 'TTD';
    case TWD = 'TWD';
    case TZS = 'TZS';
    case UAH = 'UAH';
    case UGX = 'UGX';
    case USD = 'USD';
    case UYU = 'UYU';
    case UZS = 'UZS';
    case VES = 'VES';
    case VND = 'VND';
    case VUV = 'VUV';
    case WST = 'WST';
    case XAF = 'XAF';
    case XCD = 'XCD';
    case XOF = 'XOF';
    case XPF = 'XPF';
    case YER = 'YER';
    case ZAR = 'ZAR';
    case ZMW = 'ZMW';
    case ZWL = 'ZWL';

    /**
     * Resolve the most-likely currency for an ISO 3166-1 alpha-2 country code.
     *
     * Returns null for unknown countries — caller decides on the fallback
     * (typically a configured display currency).
     */
    public static function fromCountryCode(string $countryCode): ?self
    {
        return match (mb_strtoupper($countryCode)) {
            // North America
            'US', 'AS', 'BQ', 'EC', 'SV', 'GU', 'MH', 'FM', 'MP', 'PW', 'PR', 'TC', 'TL', 'VG', 'VI' => self::USD,
            'CA' => self::CAD,
            'MX' => self::MXN,

            // Eurozone (and EUR-using territories / pegs)
            'AT', 'BE', 'CY', 'DE', 'EE', 'ES', 'FI', 'FR',
            'GR', 'HR', 'IE', 'IT', 'LT', 'LU', 'LV', 'MT',
            'NL', 'PT', 'SI', 'SK', 'AD', 'MC', 'SM', 'VA',
            'AX', 'GF', 'GP', 'MQ', 'YT', 'RE', 'PM', 'BL',
            'MF', 'XK', 'ME' => self::EUR,

            // United Kingdom + crown dependencies + GBP-pegged territories
            'GB', 'IM', 'JE', 'GG' => self::GBP,
            'FK' => self::FKP,
            'GI' => self::GIP,
            'SH' => self::SHP,

            // Asia-Pacific
            'JP' => self::JPY,
            'CN' => self::CNY,
            'HK' => self::HKD,
            'TW' => self::TWD,
            'KR' => self::KRW,
            'KP' => self::KPW,
            'SG' => self::SGD,
            'MY' => self::MYR,
            'TH' => self::THB,
            'VN' => self::VND,
            'PH' => self::PHP,
            'ID' => self::IDR,
            'AU', 'CC', 'CX', 'KI', 'NF', 'NR', 'TV' => self::AUD,
            'NZ', 'CK', 'NU', 'PN', 'TK' => self::NZD,
            'IN', 'BT' => self::INR,
            'BD' => self::BDT,
            'LK' => self::LKR,
            'NP' => self::NPR,
            'PK' => self::PKR,
            'AF' => self::AFN,
            'MM' => self::MMK,
            'KH' => self::KHR,
            'LA' => self::LAK,
            'MN' => self::MNT,
            'KZ' => self::KZT,
            'KG' => self::KGS,
            'TJ' => self::TJS,
            'TM' => self::TMT,
            'UZ' => self::UZS,
            'BN' => self::BND,
            'MO' => self::MOP,
            'PG' => self::PGK,
            'FJ' => self::FJD,
            'SB' => self::SBD,
            'TO' => self::TOP,
            'VU' => self::VUV,
            'WS' => self::WST,
            'PF', 'NC', 'WF' => self::XPF,
            'MV' => self::MVR,

            // Middle East
            'AE' => self::AED,
            'SA' => self::SAR,
            'QA' => self::QAR,
            'KW' => self::KWD,
            'BH' => self::BHD,
            'OM' => self::OMR,
            'IL', 'PS' => self::ILS,
            'JO' => self::JOD,
            'LB' => self::LBP,
            'SY' => self::SYP,
            'IR' => self::IRR,
            'IQ' => self::IQD,
            'YE' => self::YER,
            'TR' => self::TRY,

            // Africa
            'EG' => self::EGP,
            'ZA' => self::ZAR,
            'NG' => self::NGN,
            'KE' => self::KES,
            'GH' => self::GHS,
            'MA' => self::MAD,
            'DZ' => self::DZD,
            'TN' => self::TND,
            'LY' => self::LYD,
            'SD' => self::SDG,
            'SS' => self::SSP,
            'ET' => self::ETB,
            'ER' => self::ERN,
            'DJ' => self::DJF,
            'SO' => self::SOS,
            'TZ' => self::TZS,
            'UG' => self::UGX,
            'RW' => self::RWF,
            'BI' => self::BIF,
            'CD' => self::CDF,
            'AO' => self::AOA,
            'ZM' => self::ZMW,
            'ZW' => self::ZWL,
            'MW' => self::MWK,
            'MZ' => self::MZN,
            'MG' => self::MGA,
            'MU' => self::MUR,
            'SC' => self::SCR,
            'KM' => self::KMF,
            'BW' => self::BWP,
            'NA' => self::NAD,
            'SZ' => self::SZL,
            'LS' => self::LSL,
            'GM' => self::GMD,
            'GN' => self::GNF,
            'GW', 'CI', 'BF', 'BJ', 'ML', 'NE', 'SN', 'TG' => self::XOF,
            'CM', 'CF', 'TD', 'CG', 'GQ', 'GA' => self::XAF,
            'CV' => self::CVE,
            'ST' => self::STN,
            'SL' => self::SLE,
            'LR' => self::LRD,

            // Latin America & Caribbean
            'BR' => self::BRL,
            'AR' => self::ARS,
            'CL' => self::CLP,
            'CO' => self::COP,
            'PE' => self::PEN,
            'VE' => self::VES,
            'UY' => self::UYU,
            'PY' => self::PYG,
            'BO' => self::BOB,
            'GY' => self::GYD,
            'SR' => self::SRD,
            'CR' => self::CRC,
            'GT' => self::GTQ,
            'HN' => self::HNL,
            'NI' => self::NIO,
            'PA' => self::PAB,
            'CU' => self::CUP,
            'DO' => self::DOP,
            'HT' => self::HTG,
            'JM' => self::JMD,
            'BS' => self::BSD,
            'BB' => self::BBD,
            'BZ' => self::BZD,
            'TT' => self::TTD,
            'KY' => self::KYD,
            'BM' => self::BMD,
            'AW' => self::AWG,
            'CW', 'SX' => self::ANG,
            'AI', 'AG', 'DM', 'GD', 'KN', 'LC', 'VC', 'MS' => self::XCD,

            // Europe (non-Eurozone)
            'CH', 'LI' => self::CHF,
            'NO', 'SJ', 'BV' => self::NOK,
            'SE' => self::SEK,
            'DK', 'FO', 'GL' => self::DKK,
            'IS' => self::ISK,
            'PL' => self::PLN,
            'CZ' => self::CZK,
            'HU' => self::HUF,
            'RO' => self::RON,
            'BG' => self::BGN,
            'RS' => self::RSD,
            'BA' => self::BAM,
            'MK' => self::MKD,
            'AL' => self::ALL,
            'MD' => self::MDL,
            'UA' => self::UAH,
            'BY' => self::BYN,
            'RU' => self::RUB,
            'GE' => self::GEL,
            'AM' => self::AMD,
            'AZ' => self::AZN,

            default => null,
        };
    }

    /**
     * The number of minor units (decimal places) for this currency.
     *
     * Based on the ISO 4217 standard.
     */
    public function minorUnits(): int
    {
        return match ($this) {
            // 0 decimal places
            self::BIF, self::CLP, self::DJF, self::GNF,
            self::ISK, self::JPY, self::KMF, self::KPW,
            self::KRW, self::PYG, self::RWF, self::UGX,
            self::VND, self::VUV, self::XAF, self::XOF,
            self::XPF => 0,

            // 3 decimal places
            self::BHD, self::IQD, self::JOD, self::KWD,
            self::LYD, self::OMR, self::TND => 3,

            // 2 decimal places (default for most currencies)
            default => 2,
        };
    }

    /**
     * The human-readable label for this currency.
     */
    public function label(): string
    {
        return match ($this) {
            self::AED => 'United Arab Emirates Dirham',
            self::AFN => 'Afghan Afghani',
            self::ALL => 'Albanian Lek',
            self::AMD => 'Armenian Dram',
            self::ANG => 'Netherlands Antillean Guilder',
            self::AOA => 'Angolan Kwanza',
            self::ARS => 'Argentine Peso',
            self::AUD => 'Australian Dollar',
            self::AWG => 'Aruban Florin',
            self::AZN => 'Azerbaijani Manat',
            self::BAM => 'Bosnia-Herzegovina Convertible Mark',
            self::BBD => 'Barbadian Dollar',
            self::BDT => 'Bangladeshi Taka',
            self::BGN => 'Bulgarian Lev',
            self::BHD => 'Bahraini Dinar',
            self::BIF => 'Burundian Franc',
            self::BMD => 'Bermudan Dollar',
            self::BND => 'Brunei Dollar',
            self::BOB => 'Bolivian Boliviano',
            self::BRL => 'Brazilian Real',
            self::BSD => 'Bahamian Dollar',
            self::BTN => 'Bhutanese Ngultrum',
            self::BWP => 'Botswanan Pula',
            self::BYN => 'Belarusian Ruble',
            self::BZD => 'Belize Dollar',
            self::CAD => 'Canadian Dollar',
            self::CDF => 'Congolese Franc',
            self::CHF => 'Swiss Franc',
            self::CLP => 'Chilean Peso',
            self::CNY => 'Chinese Yuan',
            self::COP => 'Colombian Peso',
            self::CRC => 'Costa Rican Colon',
            self::CUP => 'Cuban Peso',
            self::CVE => 'Cape Verdean Escudo',
            self::CZK => 'Czech Koruna',
            self::DJF => 'Djiboutian Franc',
            self::DKK => 'Danish Krone',
            self::DOP => 'Dominican Peso',
            self::DZD => 'Algerian Dinar',
            self::EGP => 'Egyptian Pound',
            self::ERN => 'Eritrean Nakfa',
            self::ETB => 'Ethiopian Birr',
            self::EUR => 'Euro',
            self::FJD => 'Fijian Dollar',
            self::FKP => 'Falkland Islands Pound',
            self::GBP => 'British Pound',
            self::GEL => 'Georgian Lari',
            self::GHS => 'Ghanaian Cedi',
            self::GIP => 'Gibraltar Pound',
            self::GMD => 'Gambian Dalasi',
            self::GNF => 'Guinean Franc',
            self::GTQ => 'Guatemalan Quetzal',
            self::GYD => 'Guyanaese Dollar',
            self::HKD => 'Hong Kong Dollar',
            self::HNL => 'Honduran Lempira',
            self::HTG => 'Haitian Gourde',
            self::HUF => 'Hungarian Forint',
            self::IDR => 'Indonesian Rupiah',
            self::ILS => 'Israeli New Shekel',
            self::INR => 'Indian Rupee',
            self::IQD => 'Iraqi Dinar',
            self::IRR => 'Iranian Rial',
            self::ISK => 'Icelandic Krona',
            self::JMD => 'Jamaican Dollar',
            self::JOD => 'Jordanian Dinar',
            self::JPY => 'Japanese Yen',
            self::KES => 'Kenyan Shilling',
            self::KGS => 'Kyrgystani Som',
            self::KHR => 'Cambodian Riel',
            self::KMF => 'Comorian Franc',
            self::KPW => 'North Korean Won',
            self::KRW => 'South Korean Won',
            self::KWD => 'Kuwaiti Dinar',
            self::KYD => 'Cayman Islands Dollar',
            self::KZT => 'Kazakhstani Tenge',
            self::LAK => 'Laotian Kip',
            self::LBP => 'Lebanese Pound',
            self::LKR => 'Sri Lankan Rupee',
            self::LRD => 'Liberian Dollar',
            self::LSL => 'Lesotho Loti',
            self::LYD => 'Libyan Dinar',
            self::MAD => 'Moroccan Dirham',
            self::MDL => 'Moldovan Leu',
            self::MGA => 'Malagasy Ariary',
            self::MKD => 'Macedonian Denar',
            self::MMK => 'Myanmar Kyat',
            self::MNT => 'Mongolian Tugrik',
            self::MOP => 'Macanese Pataca',
            self::MRU => 'Mauritanian Ouguiya',
            self::MUR => 'Mauritian Rupee',
            self::MVR => 'Maldivian Rufiyaa',
            self::MWK => 'Malawian Kwacha',
            self::MXN => 'Mexican Peso',
            self::MYR => 'Malaysian Ringgit',
            self::MZN => 'Mozambican Metical',
            self::NAD => 'Namibian Dollar',
            self::NGN => 'Nigerian Naira',
            self::NIO => 'Nicaraguan Cordoba',
            self::NOK => 'Norwegian Krone',
            self::NPR => 'Nepalese Rupee',
            self::NZD => 'New Zealand Dollar',
            self::OMR => 'Omani Rial',
            self::PAB => 'Panamanian Balboa',
            self::PEN => 'Peruvian Sol',
            self::PGK => 'Papua New Guinean Kina',
            self::PHP => 'Philippine Peso',
            self::PKR => 'Pakistani Rupee',
            self::PLN => 'Polish Zloty',
            self::PYG => 'Paraguayan Guarani',
            self::QAR => 'Qatari Rial',
            self::RON => 'Romanian Leu',
            self::RSD => 'Serbian Dinar',
            self::RUB => 'Russian Ruble',
            self::RWF => 'Rwandan Franc',
            self::SAR => 'Saudi Riyal',
            self::SBD => 'Solomon Islands Dollar',
            self::SCR => 'Seychellois Rupee',
            self::SDG => 'Sudanese Pound',
            self::SEK => 'Swedish Krona',
            self::SGD => 'Singapore Dollar',
            self::SHP => 'Saint Helena Pound',
            self::SLE => 'Sierra Leonean Leone',
            self::SOS => 'Somali Shilling',
            self::SRD => 'Surinamese Dollar',
            self::SSP => 'South Sudanese Pound',
            self::STN => 'Sao Tome and Principe Dobra',
            self::SVC => 'Salvadoran Colon',
            self::SYP => 'Syrian Pound',
            self::SZL => 'Swazi Lilangeni',
            self::THB => 'Thai Baht',
            self::TJS => 'Tajikistani Somoni',
            self::TMT => 'Turkmenistani Manat',
            self::TND => 'Tunisian Dinar',
            self::TOP => 'Tongan Pa\'anga',
            self::TRY => 'Turkish Lira',
            self::TTD => 'Trinidad and Tobago Dollar',
            self::TWD => 'New Taiwan Dollar',
            self::TZS => 'Tanzanian Shilling',
            self::UAH => 'Ukrainian Hryvnia',
            self::UGX => 'Ugandan Shilling',
            self::USD => 'US Dollar',
            self::UYU => 'Uruguayan Peso',
            self::UZS => 'Uzbekistani Som',
            self::VES => 'Venezuelan Bolivar',
            self::VND => 'Vietnamese Dong',
            self::VUV => 'Vanuatu Vatu',
            self::WST => 'Samoan Tala',
            self::XAF => 'Central African CFA Franc',
            self::XCD => 'East Caribbean Dollar',
            self::XOF => 'West African CFA Franc',
            self::XPF => 'CFP Franc',
            self::YER => 'Yemeni Rial',
            self::ZAR => 'South African Rand',
            self::ZMW => 'Zambian Kwacha',
            self::ZWL => 'Zimbabwean Dollar',
        };
    }

    /**
     * The currency symbol used for display (falls back to the ISO code).
     */
    public function symbol(): string
    {
        return match ($this) {
            self::AUD, self::BBD, self::BMD, self::BND, self::BSD, self::BZD,
            self::CAD, self::FJD, self::GYD, self::HKD, self::JMD, self::KYD,
            self::LRD, self::NAD, self::NZD, self::SBD, self::SGD, self::SRD,
            self::TTD, self::USD, self::XCD => '$',

            self::EUR => '€',
            self::GBP, self::FKP, self::GIP, self::SHP => '£',
            self::JPY, self::CNY => '¥',
            self::INR => '₹',
            self::KRW, self::KPW => '₩',
            self::RUB => '₽',
            self::THB => '฿',
            self::VND => '₫',
            self::ILS => '₪',
            self::TRY => '₺',
            self::UAH => '₴',
            self::KZT => '₸',
            self::PHP => '₱',
            self::NGN => '₦',
            self::CRC => '₡',
            self::MNT => '₮',
            self::LAK => '₭',
            self::KHR => '៛',
            self::AFN => '؋',
            self::IRR, self::SAR, self::YER => '﷼',
            self::PYG => '₲',
            self::GHS => '₵',
            self::AZN => '₼',
            self::BRL => 'R$',
            self::ZAR => 'R',
            self::CHF => 'Fr.',
            self::CZK => 'Kč',
            self::DKK, self::ISK, self::NOK, self::SEK => 'kr',
            self::HUF => 'Ft',
            self::PLN => 'zł',
            self::TWD => 'NT$',
            self::MXN => 'Mex$',

            default => $this->value,
        };
    }

    /**
     * Format an amount with the currency's symbol and minor units.
     *
     * Uses thousands-separated decimal format (e.g. "$1,234.56"). For
     * locale-aware formatting use Laravel's Number::currency() helper
     * instead.
     */
    public function format(float|int|string $amount): string
    {
        $rounded = number_format(
            (float) $amount,
            $this->minorUnits(),
            '.',
            ',',
        );

        $symbol = $this->symbol();

        // ISO-code fallback (e.g. AED): add a separating space.
        return $symbol === $this->value
            ? "{$symbol} {$rounded}"
            : "{$symbol}{$rounded}";
    }
}
