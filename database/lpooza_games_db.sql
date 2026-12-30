-- =========================================================
-- LPOOZA GAMES — Video Games News Blog Database Dump
-- Charset: utf8mb4_unicode_ci (Arabic UI + English Game Titles)
-- =========================================================

CREATE DATABASE IF NOT EXISTS `lpooza_games_db`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `lpooza_games_db`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- Table structure for `admins`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `article_links`;
DROP TABLE IF EXISTS `comments`;
DROP TABLE IF EXISTS `articles`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `game_deals`;
DROP TABLE IF EXISTS `admins`;

CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` enum('admin','writer') DEFAULT 'writer',
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `admins` (`id`, `username`, `full_name`, `password`, `email`, `created_at`, `role`, `status`) VALUES
(1, 'admin', 'LPOOZA Admin', '$2y$10$NoAcYqfpX1bkX374PdLJ.uUTa88wNkhSIfXzP/5JkglByENkPGzsC', 'admin@lpoozagames.com', '2026-01-10 10:00:00', 'admin', 'approved'),
(2, 'nazim_gg', 'ناظم بن علي', '$2y$10$4gt0eOeS6TfQ6k9ys9SCHeOH9AHdLInwrfAEFnQfJOn55VaqnIGo6', 'nazim@lpoozagames.com', '2026-02-15 12:00:00', 'writer', 'approved'),
(3, 'sara_px', 'سارة خالد', '$2y$10$4upKAIXmaY36fISe1Cv/1O3PeXLBJ99h2SjPjATjsqoOehZf9ySv.', 'sara@lpoozagames.com', '2026-03-01 09:30:00', 'writer', 'approved'),
(4, 'karim_fps', 'كريم منصور', '$2y$10$8Vt00WP/AIAUFm4jFjjXB.kw6tJ6PDElTNC3yH/rG3o0/6JaO/KCC', 'karim@lpoozagames.com', '2026-04-10 14:20:00', 'writer', 'approved');

-- --------------------------------------------------------
-- Table structure for `categories`
-- --------------------------------------------------------

CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `created_at`) VALUES
(1, 'أخبار الألعاب', 'news', 'آخر أخبار صناعة الألعاب والإعلانات الرسمية من مختلف المصادر', '2026-01-10 10:00:00'),
(2, 'مراجعات', 'reviews', 'مراجعات وتقييمات متعمقة لأبرز إصدارات الحاسوب والكونسول', '2026-01-10 10:00:00'),
(3, 'ألعاب PC', 'pc', 'كل جديد ألعاب الحاسوب وروابط Steam وEpic Games وGOG', '2026-01-10 10:00:00'),
(4, 'الكونسول', 'consoles', 'تغطية PlayStation وXbox وNintendo Switch وأجهزة الألعاب المنزلية', '2026-01-10 10:00:00'),
(5, 'رياضات إلكترونية', 'esports', 'نتائج البطولات العالمية والفرق وأخبار المنافسات التنافسية', '2026-01-10 10:00:00'),
(6, 'ألعاب مستقلة', 'indie', 'جواهر الاستوديوهات المستقلة وتجارب إبداعية تستحق التجربة', '2026-01-10 10:00:00');

-- --------------------------------------------------------
-- Table structure for `articles`
-- --------------------------------------------------------

CREATE TABLE `articles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `content` longtext NOT NULL,
  `summary` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `author` varchar(100) DEFAULT 'LPOOZA Editor',
  `game_title` varchar(200) DEFAULT NULL,
  `platform` varchar(150) DEFAULT NULL,
  `score` decimal(3,1) DEFAULT NULL,
  `source_name` varchar(100) DEFAULT NULL,
  `source_url` varchar(500) DEFAULT NULL,
  `is_featured` tinyint(1) DEFAULT 0,
  `is_breaking` tinyint(1) DEFAULT 0,
  `views` int(11) DEFAULT 0,
  `status` enum('published','draft') DEFAULT 'published',
  `published_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `admin_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `articles_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `articles` (`id`, `category_id`, `title`, `slug`, `content`, `summary`, `image`, `author`, `game_title`, `platform`, `score`, `source_name`, `source_url`, `is_featured`, `is_breaking`, `views`, `status`, `published_at`, `admin_id`) VALUES
(1, 1, 'إطلاق Grand Theft Auto VI التاريخي: ماذا ينتظرك في Vice City؟', 'gta-vi-historic-launch', '<p>بعد سنوات من الترقب والتأجيلات المتتالية، أطلقت <strong>Rockstar Games</strong> رسمياً لعبة <bdi dir="ltr">Grand Theft Auto VI</bdi> في 19 نوفمبر 2026 على منصتي <bdi dir="ltr">PlayStation 5</bdi> و<bdi dir="ltr">Xbox Series X|S</bdi>، لتعيد اللاعبين إلى أضواء ولاية ليونيدا ومدينة <bdi dir="ltr">Vice City</bdi> بتفاصيل لم تشهدها الصناعة من قبل.</p><h3>أبرز ما يميز الإطلاق</h3><ul><li>عالم مفتوح ضخم يجمع بين المدينة الصاخبة والسواحل والمناطق البرية بتفاصيل ديناميكية مذهلة.</li><li>قصة سينمائية تركز على شخصيتي لوسيا وجيسون بأسلوب سرد أكثر نضجاً وتفاعلاً.</li><li>أداء تقني متقدم على أجهزة الجيل الحالي مع وعد بدعم مستمر وتحديثات مستقبلية.</li></ul><p>لم تحدد Rockstar Games بعد موعداً رسمياً لنسخة الحاسوب الشخصي <bdi dir="ltr">PC</bdi>، لكن يمكنك متابعة روابط اللعبة الرسمية من متاجر PlayStation وXbox وموقع Rockstar في قسم المصادر بالأسفل.</p>', 'التغطية الكاملة لإطلاق GTA VI العالمي على PS5 وXbox Series X|S مع روابط المتاجر والمصادر الرسمية.', 'assets/uploads/articles/featured_gaming.jpg', 'ناظم بن علي', 'Grand Theft Auto VI', 'PS5, Xbox Series X|S', 9.8, 'Rockstar Games', 'https://www.rockstargames.com/VI', 1, 1, 12840, 'published', '2026-12-28 18:30:00', 2),

(2, 1, 'Team Cherry تكشف تفاصيل توسعة Sea of Sorrow المجانية للعبة Silksong', 'hollow-knight-silksong-sea-of-sorrow', '<p>بعد نجاح <bdi dir="ltr">Hollow Knight: Silksong</bdi> المدوي منذ صدورها في سبتمبر 2025 وتجاوز مبيعاتها حاجز 7 ملايين نسخة، فاجأ فريق <strong>Team Cherry</strong> مجتمع اللاعبين بالإعلان عن التوسعة المجانية الكبرى <bdi dir="ltr">Sea of Sorrow</bdi>.</p><h3>ماذا تضيف التوسعة الجديدة؟</h3><ul><li>مناطق بحرية جديدة كلياً مليئة بالأسرار والزعماء المبتكرين.</li><li>أدوات ومهارات قتالية إضافية توسع أسلوب لعب Hornet السريع.</li><li>دعم كامل للتحديث على كافة المنصات بما فيها <bdi dir="ltr">PC</bdi> و<bdi dir="ltr">Switch 2</bdi> و<bdi dir="ltr">PS5</bdi> و<bdi dir="ltr">Xbox</bdi>.</li></ul><p>اخترنا لك روابط <bdi dir="ltr">Hollow Knight: Silksong</bdi> عبر Steam وPlayStation وXbox وNintendo eShop والموقع الرسمي لفريق Team Cherry أسفل المقال.</p>', 'تحديث ضخم ومجاني قادم للعبة Hollow Knight: Silksong بعد تجاوزها حاجز 7 ملايين نسخة مباعة.', 'assets/uploads/articles/indie_forest.jpg', 'سارة خالد', 'Hollow Knight: Silksong', 'PC, PS5, Xbox, Switch / Switch 2', 9.4, 'Team Cherry', 'https://www.teamcherry.com.au/', 0, 1, 8920, 'published', '2026-12-26 14:15:00', 3),

(3, 2, 'مراجعة النسخة الكاملة من Hades II: قمة ألعاب الروجلايك؟', 'hades-ii-complete-review', '<p>انتقلت <strong>Supergiant Games</strong> بلعبة <bdi dir="ltr">Hades II</bdi> من مرحلة الوصول المبكر إلى الإطلاق الكامل 1.0 في سبتمبر 2025 على الحاسوب وSwitch وSwitch 2، ثم وسعت رحلتها إلى <bdi dir="ltr">PlayStation 5</bdi> و<bdi dir="ltr">Xbox Series X|S</bdi> وخدمة <bdi dir="ltr">Game Pass</bdi> في أبريل 2026.</p><h3>نقاط القوة</h3><ul><li>أسلوب قتال سريع وعميق يمزج السحر والهجمات التكتيكية بأناقة.</li><li>إخراج فني وموسيقى ساحرة تعزز كل مواجهة ضد الزعماء.</li><li>محتوى ضخم وقابلية إعادة لعب هائلة عبر مسارات متعددة وشخصيات آسرة.</li></ul><p>إذا لم تخض التجربة بعد، تحقق من الروابط المباشرة للعبة على Steam وEpic Games وXbox وموقع Supergiant Games بالأسفل.</p>', 'مراجعة شاملة لإصدار Hades II الكامل بعد توفره على PC والكونسول مع تقييمنا وروابط الشراء.', 'assets/uploads/articles/review_scifi.jpg', 'ناظم بن علي', 'Hades II', 'PC, Mac, Switch 2, PS5, Xbox', 9.5, 'Supergiant Games', 'https://www.supergiantgames.com/', 0, 0, 7450, 'published', '2026-12-23 11:00:00', 2),

(4, 2, 'مراجعة DOOM: The Dark Ages وتوسعة Revelations — قوة الدرع والمنشار', 'doom-the-dark-ages-review', '<p>قدمت <strong>id Software</strong> عبر <bdi dir="ltr">DOOM: The Dark Ages</bdi> مقاربة أكثر ثقلاً وقوة مقارنة بالأجزاء السابقة، لتتحول كل ساحة قتال إلى سيمفونية من الدمار التكتيكي بفضل الدرع المسنن والآليات العملاقة.</p><h3>إضافة Revelations تعيد إشعال الحماس</h3><p>مع إطلاق توسعة <bdi dir="ltr">Revelations</bdi> في يوليو 2026، حصلت اللعبة على مراحل فانتازيا مظلمة جديدة وتحديات زعماء أشد شراسة.</p><ul><li>نظام صد ورمي بالدرع يمنح إيقاعاً قتالياً فريداً.</li><li>تصميم مراحل واسع يجمع بين الفانتازيا القوطية والخيال العلمي.</li><li>أداء ثابت وسلس على PC وPS5 وXbox Series X|S.</li></ul>', 'كيف أعادت DOOM: The Dark Ages صياغة أسلوب التصويب السريع مع توسعة Revelations الجديدة؟', 'assets/uploads/articles/review_rpg.jpg', 'كريم منصور', 'DOOM: The Dark Ages', 'PC, PS5, Xbox Series X|S', 9.0, 'Eurogamer', 'https://www.eurogamer.net/', 0, 0, 6120, 'published', '2026-12-20 16:45:00', 4),

(5, 3, 'نسخة الحاسوب من Death Stranding 2: On the Beach — تحفة تقنية من Nixxes', 'death-stranding-2-pc-review', '<p>بعد إطلاقها الحصري على <bdi dir="ltr">PlayStation 5</bdi> في يونيو 2025، وصلت تحفة هيديو كوجيما <bdi dir="ltr">Death Stranding 2: On the Beach</bdi> إلى الحاسوب الشخصي في مارس 2026 بفضل عمل استوديو <strong>Nixxes Software</strong> المتقن.</p><h3>تحسينات نسخة PC</h3><ul><li>دعم كامل للشاشات العريضة <bdi dir="ltr">Ultrawide</bdi> وتقنيات رفع الدقة وتوليد الإطارات.</li><li>مرونة عالية في إعدادات الرسوميات لتعمل بكفاءة على طيف واسع من البطاقات.</li><li>رحلة بصرية وصوتية استثنائية تطرح سؤالاً عميقاً: هل كان يجب أن نتواصل؟</li></ul>', 'تحليل شامل لأداء Death Stranding 2 على الحاسوب الشخصي وروابط Steam وPlayStation Store.', 'assets/uploads/articles/pc_rig.jpg', 'ناظم بن علي', 'Death Stranding 2: On the Beach', 'PC, PS5', 9.2, 'Kojima Productions', 'https://www.kojimaproductions.jp/', 0, 0, 6810, 'published', '2026-12-17 13:20:00', 2),

(6, 3, 'Cyberpunk 2077 في 2026: Steam أم Epic Games أم GOG؟ دليلك للاختيار', 'cyberpunk-2077-store-comparison', '<p>تعد <bdi dir="ltr">Cyberpunk 2077</bdi> واحدة من الألعاب النادرة التي تتوفر بشكل متزامن على أبرز متاجر الحاسوب والكونسول، مما يتيح للاعبين حرية اختيار المنصة الأنسب لتجربتهم.</p><h3>مقارنة سريعة بين متاجر PC</h3><ul><li><strong>Steam:</strong> أفضل تكامل مجتمعي ودعم Steam Cloud والورش والمراجعات التفصيلية.</li><li><strong>GOG:</strong> نسخة خالية تماماً من <bdi dir="ltr">DRM</bdi> وملكية كاملة لملفات التثبيت الاحتياطية.</li><li><strong>Epic Games Store:</strong> خيار ممتاز أثناء مواسم التخفيضات وكوبونات المتجر.</li></ul><p>تجدون جميع روابط <bdi dir="ltr">Cyberpunk 2077</bdi> الرسمية عبر المتاجر الخمسة أسفل المقال.</p>', 'مقارنة عملية بين متاجر Steam وEpic Games وGOG وPlayStation وXbox لشراء Cyberpunk 2077.', 'assets/uploads/articles/pc_library.jpg', 'سارة خالد', 'Cyberpunk 2077', 'PC, PS5, Xbox Series X|S', 9.0, 'PC Gamer', 'https://www.pcgamer.com/', 0, 0, 5430, 'published', '2026-12-14 09:00:00', 3),

(7, 3, 'لماذا لا تزال Baldur''s Gate 3 المعيار الذهبي لألعاب تقمص الأدوار على PC؟', 'baldurs-gate-3-rpg-benchmark', '<p>رغم مرور وقت على صدورها، تواصل <bdi dir="ltr">Baldur''s Gate 3</bdi> من استوديو <strong>Larian Studios</strong> تصدّر قوائم الأكثر لعباً وتقييماً بفضل حرية الاختيار غير المسبوقة وعمق القصة التفاعلية.</p><ul><li>أكثر من مئة ساعة من المغامرات والقرارات ذات الأثر الحقيقي.</li><li>دعم رسمي للتعديلات <bdi dir="ltr">Mods</bdi> وتجربة لعب تعاوني سلسة.</li><li>متوفرة على <bdi dir="ltr">Steam</bdi> و<bdi dir="ltr">GOG</bdi> بدون DRM، بالإضافة إلى <bdi dir="ltr">PS5</bdi> و<bdi dir="ltr">Xbox</bdi>.</li></ul>', 'نظرة على أسرار استمرار تألق Baldur''s Gate 3 وروابطها الرسمية عبر مختلف المتاجر.', 'assets/uploads/articles/news_studio.jpg', 'ناظم بن علي', 'Baldur''s Gate 3', 'PC, Mac, PS5, Xbox Series X|S', 9.7, 'IGN', 'https://www.ign.com/', 0, 0, 4980, 'published', '2026-12-11 19:10:00', 2),

(8, 4, 'Monster Hunter Wilds تصل إلى Nintendo Switch 2: تجربة صيد متنقلة مذهلة', 'monster-hunter-wilds-switch-2', '<p>وسّعت <strong>Capcom</strong> نطاق لعبتها الضخمة <bdi dir="ltr">Monster Hunter Wilds</bdi> عبر إطلاق نسخة <bdi dir="ltr">Nintendo Switch 2</bdi> في ديسمبر 2026، لتنضم إلى نسخ الحاسوب وPS5 وXbox التي انطلقت في فبراير 2025.</p><h3>ما الجديد في التجربة المحمولة؟</h3><ul><li>الحفاظ على الأنظمة البيئية الديناميكية والطقس المتقلب أثناء الصيد.</li><li>ميزة اللعب التعاوني والتنقل السلس عبر مطية <bdi dir="ltr">Seikret</bdi>.</li><li>فرصة مثالية لخوض المهمات السريعة في الوضع المحمول أو على التلفاز.</li></ul>', 'كيف أضافت نسخة Switch 2 حياة جديدة للعبة Monster Hunter Wilds مع روابط جميع المنصات.', 'assets/uploads/articles/console_handheld.jpg', 'كريم منصور', 'Monster Hunter Wilds', 'PC, PS5, Xbox Series X|S, Switch 2', 9.1, 'GameSpot', 'https://www.gamespot.com/', 0, 0, 5670, 'published', '2026-12-08 15:00:00', 4),

(9, 4, 'Elden Ring على PS5 وXbox وPC: دليلك للعودة إلى الأراضي الوسطى', 'elden-ring-guide-multi-platform', '<p>تبقى <bdi dir="ltr">Elden Ring</bdi> من <strong>FromSoftware</strong> تجربة أساسية لكل عاشق لألعاب الأكشن وتقمص الأدوار، سواء كنت تعود إليها في جولة جديدة أو تبدأ رحلتك الأولى.</p><ul><li>استكشاف حر بالكامل داخل عالم شاسع يخفي أسراراً ومواجهات أسطورية.</li><li>تنوع مذهل في بناء الشخصيات والأسلحة والتعاويذ.</li><li>متوفرة على <bdi dir="ltr">Steam</bdi> و<bdi dir="ltr">PlayStation</bdi> و<bdi dir="ltr">Xbox</bdi> مع مجتمع لاعبين نشط جداً.</li></ul>', 'كل ما تحتاج معرفته قبل العودة إلى Elden Ring مع روابط المتاجر الرسمية للمنصات الثلاث.', 'assets/uploads/articles/review_rpg.jpg', 'سارة خالد', 'Elden Ring', 'PC, PS5, PS4, Xbox Series X|S', 9.6, 'IGN', 'https://www.ign.com/', 0, 0, 4210, 'published', '2026-12-04 12:30:00', 3),

(10, 4, 'مقارنة أجهزة الكونسول ووحدات التحكم في ختام 2026: ماذا تشتري الآن؟', 'console-buyer-guide-winter-2026', '<p>مع ازدحام موسم الأعياد وصدور أضخم ألعاب الجيل، يتساءل كثير من اللاعبين عن المنصة الأنسب لاقتنائها في نهاية 2026 بين <bdi dir="ltr">PlayStation 5</bdi> و<bdi dir="ltr">Xbox Series X|S</bdi> و<bdi dir="ltr">Nintendo Switch 2</bdi>.</p><ol><li><strong>PlayStation 5:</strong> مكتبة حصريات قوية ووحدة تحكم DualSense الغامرة.</li><li><strong>Xbox Series X|S:</strong> القيمة الاقتصادية الأبرز بفضل اشتراك <bdi dir="ltr">Game Pass</bdi>.</li><li><strong>Nintendo Switch 2:</strong> المرونة الفريدة بين الوضع المحمول والمنزلي وحصريات نينتندو.</li></ol>', 'دليل سريع ومباشر لاختيار جهاز الكونسول الأنسب لك في شتاء 2026 مع روابط المتاجر الرسمية.', 'assets/uploads/articles/console_controller.jpg', 'كريم منصور', 'Console Hardware 2026', 'PS5, Xbox Series X|S, Switch 2', NULL, 'Eurogamer', 'https://www.eurogamer.net/', 0, 0, 3890, 'published', '2026-11-30 10:15:00', 4),

(11, 5, 'Bilibili Gaming تتوَّج بطلة العالم في League of Legends Worlds 2026', 'lol-worlds-2026-blg-champion', '<p>شهدت قاعة <strong>Barclays Center</strong> في بروكلين بنيويورك لحظة تاريخية في عالم الرياضات الإلكترونية، حيث تمكن فريق <strong>Bilibili Gaming (BLG)</strong> الصيني من انتزاع أول لقب عالمي له بعد تغلبه على <strong>Gen.G</strong> الكوري بنتيجة 3–1 في نهائي <bdi dir="ltr">Worlds 2026</bdi>.</p><ul><li>نهائي مثير كسر سلسلة هيمنة T1 التي استمرت في المواسم الماضية.</li><li>أرقام مشاهدة قياسية عبر البثوث الرسمية على Twitch وYouTube.</li><li>أداء فردي وجماعي متقن من تشكيلة BLG في جميع الجولات الحاسمة.</li></ul>', 'ملخص نهائي League of Legends Worlds 2026 في نيويورك وتتويج Bilibili Gaming التاريخي.', 'assets/uploads/articles/esports_arena.jpg', 'كريم منصور', 'League of Legends', 'PC', NULL, 'Liquipedia', 'https://liquipedia.net/leagueoflegends/World_Championship/2026', 0, 1, 7120, 'published', '2026-11-26 20:00:00', 4),

(12, 5, 'VALORANT Champions 2026: فريق LOUD يخطف اللقب في شنغهاي', 'valorant-champions-2026-loud', '<p>اختتمت بطولة <bdi dir="ltr">VALORANT Champions 2026</bdi> في قاعة <strong>Mercedes-Benz Arena</strong> بمدينة شنغهاي الصينية بمواجهة نارية توج فيها فريق <strong>LOUD</strong> باللقب العالمي أمام <strong>Team Vitality</strong>.</p><p>أثبتت البطولة التي امتدت من 24 سبتمبر إلى 18 أكتوبر 2026 تطور المستوى التكتيكي للفرق العالمية واشتداد المنافسة بين المناطق المختلفة.</p>', 'تفاصيل فوز LOUD بكأس VALORANT Champions 2026 في شنغهاي وأبرز لقطات البطولة.', 'assets/uploads/articles/esports_arena.jpg', 'كريم منصور', 'VALORANT', 'PC, PS5, Xbox', NULL, 'Liquipedia', 'https://liquipedia.net/valorant/VCT/2026/Champions', 0, 0, 4560, 'published', '2026-11-18 17:40:00', 4),

(13, 5, 'ملخص CS2 Majors 2026: من IEM Cologne إلى PGL Major Singapore', 'cs2-majors-2026-recap', '<p>حظي عشاق <bdi dir="ltr">Counter-Strike 2</bdi> بموسم استثنائي خلال عام 2026 مع بطولتي <strong>Major</strong> ضخمتين جمعتا أوروبا وآسيا.</p><ul><li><strong>IEM Cologne Major 2026:</strong> أقيمت في ألمانيا خلال يونيو وانتهت بتتويج Team Falcons.</li><li><strong>PGL Major Singapore 2026:</strong> أول بطولة Major تُقام في جنوب شرق آسيا لاختتام موسم المنافسات في ديسمبر 2026.</li></ul>', 'جولة شاملة على أبرز محطات موسم Counter-Strike 2 التنافسي خلال عام 2026.', 'assets/uploads/articles/news_showcase.jpg', 'ناظم بن علي', 'Counter-Strike 2', 'PC', NULL, 'Liquipedia', 'https://liquipedia.net/counterstrike/PGL/2026/Singapore', 0, 0, 3940, 'published', '2026-12-15 21:00:00', 2),

(14, 6, 'Hollow Knight: التحفة المستقلة التي لا تفقد بريقها أبداً', 'hollow-knight-timeless-indie', '<p>قبل خوض مغامرة <bdi dir="ltr">Silksong</bdi>، تظل <bdi dir="ltr">Hollow Knight</bdi> الأولى مدخلاً مثالياً لكل من يبحث عن تحدٍ عادل واستكشاف غني وموسيقى ساحرة من فريق مستقل صغير.</p><ul><li>أسلوب رسم يدوي متقن يضفي روحاً خالدة على مملكة Hallownest.</li><li>سعر اقتصادي ومحتوى ضخم يتجاوز 40 ساعة لعب.</li><li>متوفرة على جميع المتاجر الكبرى: Steam وGOG وPlayStation وXbox وSwitch.</li></ul>', 'لماذا تستحق Hollow Knight الأصلية مكاناً دائماً في مكتبتك؟ مع روابط الشراء من 5 متاجر.', 'assets/uploads/articles/indie_island.jpg', 'سارة خالد', 'Hollow Knight', 'PC, PS4, Xbox One, Switch', 9.4, 'GOG', 'https://www.gog.com/en/game/hollow_knight', 0, 0, 4820, 'published', '2026-11-12 13:00:00', 3),

(15, 6, 'أبرز الألعاب المستقلة التي خطفت الأضواء في عام 2026', 'best-indie-games-2026', '<p>أثبتت ساحة الألعاب المستقلة <bdi dir="ltr">Indie Games</bdi> مجدداً في 2026 أنها منبع الابتكار الحقيقي في الصناعة، بتجارب جريئة تتراوح بين الرسوم الكلاسيكية والسرد السينمائي.</p><ul><li><strong>MOUSE: P.I. For Hire:</strong> لعبة تصويب مستوحاة من رسوم ثلاثينيات القرن الماضي وأجواء النوار.</li><li><strong>Mina the Hollower:</strong> مغامرة أكشن قوطية من مطوري Shovel Knight.</li><li><strong>REPLACED:</strong> منصة أكشن خيال علمي بتقنية 2.5D مذهلة.</li><li><strong>Mewgenics:</strong> عودة استراتيجية روجلايك طال انتظارها.</li></ul>', 'قائمة LPOOZA GAMES المختارة لألمع الألعاب المستقلة التي صنعت ضجة في عام 2026.', 'assets/uploads/articles/indie_forest.jpg', 'سارة خالد', 'Indie Highlights 2026', 'PC, Switch 2, PS5, Xbox', NULL, 'Itch.io', 'https://itch.io/games/free', 0, 0, 5210, 'published', '2026-12-22 10:45:00', 3);

-- --------------------------------------------------------
-- Table structure for `article_links` (Multi-source links!)
-- --------------------------------------------------------

CREATE TABLE `article_links` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `article_id` int(11) NOT NULL,
  `source_name` varchar(100) NOT NULL,
  `url` varchar(500) NOT NULL,
  `link_type` enum('store','news','trailer','wiki','official') DEFAULT 'store',
  `price_label` varchar(50) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `article_id` (`article_id`),
  CONSTRAINT `article_links_ibfk_1` FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `article_links` (`article_id`, `source_name`, `url`, `link_type`, `price_label`, `sort_order`) VALUES
-- 1. GTA VI
(1, 'Official Site', 'https://www.rockstargames.com/VI', 'official', 'Rockstar', 1),
(1, 'PlayStation Store', 'https://store.playstation.com/concept/10001024', 'store', 'PS5', 2),
(1, 'Xbox Store', 'https://www.xbox.com/games/store/grand-theft-auto-vi/9p015433ghst', 'store', 'Xbox', 3),
(1, 'IGN', 'https://www.ign.com/', 'news', 'News', 4),

-- 2. Hollow Knight: Silksong
(2, 'Steam', 'https://store.steampowered.com/app/1030300/Hollow_Knight_Silksong/', 'store', 'PC', 1),
(2, 'PlayStation Store', 'https://store.playstation.com/concept/10002138', 'store', 'PS5', 2),
(2, 'Xbox Store', 'https://www.xbox.com/games/store/hollow-knight-silksong/9pjn0869dm4z', 'store', 'Game Pass', 3),
(2, 'Nintendo eShop', 'https://www.nintendo.com/store/products/hollow-knight-silksong-switch/', 'store', 'Switch', 4),
(2, 'Official Site', 'https://www.teamcherry.com.au/', 'official', 'Team Cherry', 5),

-- 3. Hades II
(3, 'Steam', 'https://store.steampowered.com/app/1145350/Hades_II/', 'store', 'PC', 1),
(3, 'Epic Games', 'https://store.epicgames.com/p/hades-ii-9533f5', 'store', 'PC', 2),
(3, 'Xbox Store', 'https://www.xbox.com/en-US/games/all-games', 'store', 'Game Pass', 3),
(3, 'Official Site', 'https://www.supergiantgames.com/', 'official', 'Supergiant', 4),

-- 4. DOOM: The Dark Ages
(4, 'Steam', 'https://store.steampowered.com/app/3017860/DOOM_The_Dark_Ages/', 'store', 'PC', 1),
(4, 'PlayStation Store', 'https://store.playstation.com/concept/10006798', 'store', 'PS5', 2),
(4, 'Xbox Store', 'https://www.xbox.com/games/store/doom-the-dark-ages/9nblggh4v03d', 'store', 'Xbox', 3),
(4, 'Eurogamer', 'https://www.eurogamer.net/', 'news', 'Review', 4),

-- 5. Death Stranding 2
(5, 'Steam', 'https://store.steampowered.com/app/3280350/DEATH_STRANDING_2_ON_THE_BEACH/', 'store', 'PC', 1),
(5, 'PlayStation Store', 'https://store.playstation.com/concept/10005741', 'store', 'PS5', 2),
(5, 'Official Site', 'https://www.kojimaproductions.jp/', 'official', 'Kojima', 3),

-- 6. Cyberpunk 2077 (5 stores!)
(6, 'Steam', 'https://store.steampowered.com/app/1091500/Cyberpunk_2077/', 'store', 'PC', 1),
(6, 'GOG', 'https://www.gog.com/en/game/cyberpunk_2077', 'store', 'DRM-Free', 2),
(6, 'Epic Games', 'https://store.epicgames.com/p/cyberpunk-2077', 'store', 'PC', 3),
(6, 'PlayStation Store', 'https://store.playstation.com/concept/10000305', 'store', 'PS5', 4),
(6, 'Xbox Store', 'https://www.xbox.com/en-US/games/store/cyberpunk-2077/9nxwqgj4p9k8', 'store', 'Xbox', 5),

-- 7. Baldur's Gate 3
(7, 'Steam', 'https://store.steampowered.com/app/1086940/Baldurs_Gate_3/', 'store', 'PC', 1),
(7, 'GOG', 'https://www.gog.com/en/game/baldurs_gate_3', 'store', 'DRM-Free', 2),
(7, 'PlayStation Store', 'https://store.playstation.com/en-us/concept/10003784', 'store', 'PS5', 3),
(7, 'Xbox Store', 'https://www.xbox.com/en-US/games/store/baldurs-gate-3/9nj71tlgkqsz', 'store', 'Xbox', 4),

-- 8. Monster Hunter Wilds
(8, 'Steam', 'https://store.steampowered.com/app/2246340/Monster_Hunter_Wilds/', 'store', 'PC', 1),
(8, 'PlayStation Store', 'https://store.playstation.com/concept/10008544', 'store', 'PS5', 2),
(8, 'Xbox Store', 'https://www.xbox.com/games/store/monster-hunter-wilds/9pp02z685m7l', 'store', 'Xbox', 3),
(8, 'Nintendo eShop', 'https://www.nintendo.com/us/store/', 'store', 'Switch 2', 4),

-- 9. Elden Ring
(9, 'Steam', 'https://store.steampowered.com/app/1245620/ELDEN_RING/', 'store', 'PC', 1),
(9, 'PlayStation Store', 'https://www.playstation.com/en-us/games/elden-ring/', 'store', 'PS5', 2),
(9, 'Xbox Store', 'https://www.xbox.com/en-US/games/elden-ring/', 'store', 'Xbox', 3),

-- 10. Console Hardware Guide
(10, 'PlayStation Store', 'https://store.playstation.com/pages/deals', 'store', 'PS5', 1),
(10, 'Xbox Store', 'https://www.xbox.com/en-US/games/all-games', 'store', 'Xbox', 2),
(10, 'Nintendo eShop', 'https://www.nintendo.com/us/store/sales-and-deals/', 'store', 'Switch 2', 3),

-- 11. LoL Worlds 2026
(11, 'Liquipedia', 'https://liquipedia.net/leagueoflegends/World_Championship/2026', 'wiki', 'Results', 1),
(11, 'YouTube Trailer', 'https://www.youtube.com/gaming', 'trailer', 'VODs', 2),

-- 12. VALORANT Champions 2026
(12, 'Liquipedia', 'https://liquipedia.net/valorant/VCT/2026/Champions', 'wiki', 'Bracket', 1),
(12, 'Twitch', 'https://www.twitch.tv/directory/category/valorant', 'trailer', 'Streams', 2),

-- 13. CS2 Majors 2026
(13, 'Liquipedia', 'https://liquipedia.net/counterstrike/PGL/2026/Singapore', 'wiki', 'Singapore', 1),
(13, 'Steam', 'https://store.steampowered.com/app/730/CounterStrike_2/', 'store', 'Free', 2),

-- 14. Hollow Knight
(14, 'Steam', 'https://store.steampowered.com/app/367520/Hollow_Knight/', 'store', 'PC', 1),
(14, 'GOG', 'https://www.gog.com/en/game/hollow_knight', 'store', 'DRM-Free', 2),
(14, 'PlayStation Store', 'https://store.playstation.com/en-us/product/EP1805-CUSA13285_00-HOLLOWKNIGHT0000', 'store', 'PS4/PS5', 3),
(14, 'Xbox Store', 'https://www.xbox.com/en-US/games/store/hollow-knight-voidheart-edition/c51001ccnxwj', 'store', 'Xbox', 4),
(14, 'Nintendo eShop', 'https://www.nintendo.com/us/store/products/hollow-knight-switch/', 'store', 'Switch', 5),

-- 15. Best Indie Games 2026
(15, 'Itch.io', 'https://itch.io/games/free', 'store', 'Free Indies', 1),
(15, 'Steam', 'https://store.steampowered.com/specials/', 'store', 'Deals', 2),
(15, 'PC Gamer', 'https://www.pcgamer.com/', 'news', 'List', 3);

-- --------------------------------------------------------
-- Table structure for `comments`
-- --------------------------------------------------------

CREATE TABLE `comments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `article_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `comment` text NOT NULL,
  `rating` tinyint(4) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `article_id` (`article_id`),
  CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `comments` (`article_id`, `name`, `email`, `comment`, `rating`, `status`, `created_at`) VALUES
(1, 'ياسين', NULL, 'التفاصيل في Vice City خيالية فعلاً! ننتظر إعلان نسخة PC بفارغ الصبر.', 5, 'approved', '2026-12-28 21:00:00'),
(1, 'أمين', NULL, 'فكرة جمع روابط PlayStation وXbox وRockstar داخل المقال ممتازة جداً.', 5, 'approved', '2026-12-29 10:15:00'),
(2, 'لينا', NULL, 'أخيراً Sea of Sorrow! فريق Team Cherry لم يخيب ظننا.', 5, 'approved', '2026-12-26 18:20:00'),
(3, 'مروان', NULL, 'Hades II من أمتع الألعاب التي جربتها هذا العام، تستحق 9.5 وأكثر.', 5, 'approved', '2026-12-24 09:40:00'),
(6, 'خالد', NULL, 'أفضل نسخة بالنسبة لي هي GOG لأنها بدون DRM وسهلة الحفظ.', 4, 'approved', '2026-12-15 14:10:00'),
(11, 'يوسف', NULL, 'نهائي BLG ضد Gen.G كان جنونياً، مبروك لأبطال العالم الجدد!', 5, 'approved', '2026-11-27 12:00:00');

-- --------------------------------------------------------
-- Table structure for `game_deals` (Releases & Deals Hub)
-- --------------------------------------------------------

CREATE TABLE `game_deals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `platform` varchar(100) NOT NULL,
  `store_slug` varchar(50) NOT NULL,
  `item_type` enum('deal','free','release') DEFAULT 'deal',
  `discount_pct` tinyint(4) DEFAULT 0,
  `price_now` varchar(40) DEFAULT NULL,
  `price_old` varchar(40) DEFAULT NULL,
  `release_date` date DEFAULT NULL,
  `summary_ar` varchar(300) DEFAULT NULL,
  `url` varchar(500) NOT NULL,
  `is_featured` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `game_deals` (`title`, `platform`, `store_slug`, `item_type`, `discount_pct`, `price_now`, `price_old`, `release_date`, `summary_ar`, `url`, `is_featured`) VALUES
('Epic Games Free Games', 'PC', 'epic', 'free', 100, 'مجاني أسبوعياً', NULL, NULL, 'صفحة الألعاب المجانية الأسبوعية الرسمية على متجر Epic Games — احفظها في مكتبتك مجاناً.', 'https://store.epicgames.com/en-US/free-games', 1),
('Itch.io Free Indie Picks', 'PC / Web', 'itch', 'free', 100, 'مجاني', NULL, NULL, 'آلاف الألعاب المستقلة المجانية والمبتكرة من مطورين حول العالم مباشرة من Itch.io.', 'https://itch.io/games/free', 0),
('Steam Specials Hub', 'PC', 'steam', 'deal', 0, 'تخفيضات حية', NULL, NULL, 'أحدث عروض Steam اليومية والأسبوعية والموسمية لجميع أنواع الألعاب.', 'https://store.steampowered.com/specials/', 1),
('Cyberpunk 2077 (DRM-Free)', 'PC', 'gog', 'deal', 0, 'DRM-Free', NULL, NULL, 'احصل على Cyberpunk 2077 على متجر GOG بدون حماية DRM مع ملفات التثبيت الكاملة.', 'https://www.gog.com/en/game/cyberpunk_2077', 1),
('PlayStation Store Deals', 'PS5 / PS4', 'playstation', 'deal', 0, 'عروض PS', NULL, NULL, 'تصفح أحدث تخفيضات PlayStation Store الرسمية لأجهزة PS5 وPS4.', 'https://store.playstation.com/pages/deals', 1),
('Nintendo eShop Sales', 'Switch / Switch 2', 'nintendo', 'deal', 0, 'عروض eShop', NULL, NULL, 'صفحة التخفيضات الرسمية لألعاب Nintendo Switch وSwitch 2.', 'https://www.nintendo.com/us/store/sales-and-deals/', 1),
('Baldur''s Gate 3 (DRM-Free)', 'PC', 'gog', 'deal', 0, 'DRM-Free', NULL, NULL, 'نسخة GOG الكاملة من واحدة من أعظم ألعاب RPG في التاريخ.', 'https://www.gog.com/en/game/baldurs_gate_3', 0),
('Grand Theft Auto VI', 'PS5, Xbox Series X|S', 'playstation', 'release', 0, 'متوفرة الآن', NULL, '2026-11-19', 'إطلاق Rockstar Games المنتظر في Vice City متوفر الآن عبر PlayStation وXbox.', 'https://www.rockstargames.com/VI', 1),
('Hades II', 'Xbox / Game Pass', 'xbox', 'release', 0, 'Game Pass', NULL, '2026-04-14', 'متوفرة على Xbox Series X|S وخدمة Xbox Game Pass منذ أبريل 2026.', 'https://www.xbox.com/en-US/games/all-games', 1),
('Death Stranding 2 (PC)', 'PC', 'steam', 'release', 0, 'نسخة PC', NULL, '2026-03-19', 'بورت Nixxes Software الرسمي على Steam مع دعم الشاشات العريضة.', 'https://store.steampowered.com/app/3280350/DEATH_STRANDING_2_ON_THE_BEACH/', 0),
('Hollow Knight: Silksong', 'PC / Consoles', 'steam', 'release', 0, 'متوفرة الآن', NULL, '2025-09-04', 'اللعبة المنتظرة من Team Cherry متوفرة الآن مع إعلان توسعة Sea of Sorrow المجانية.', 'https://store.steampowered.com/app/1030300/Hollow_Knight_Silksong/', 0),
('Monster Hunter Wilds', 'PC / PS5 / Xbox / Switch 2', 'steam', 'release', 0, 'متوفرة الآن', NULL, '2025-02-28', 'تجربة صيد الوحوش المفتوحة من Capcom المتوفرة الآن على جميع المنصات الرئيسية.', 'https://store.steampowered.com/app/2246340/Monster_Hunter_Wilds/', 0);

COMMIT;
