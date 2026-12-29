-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 29, 2026 at 05:29 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `quiz_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_sessions`
--

CREATE TABLE `academic_sessions` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `academic_year` varchar(30) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('upcoming','active','completed','archived') NOT NULL DEFAULT 'active',
  `archive_pdf_path` varchar(255) DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL,
  `test_date` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `academic_sessions`
--

INSERT INTO `academic_sessions` (`id`, `name`, `academic_year`, `start_date`, `end_date`, `is_current`, `status`, `archive_pdf_path`, `archived_at`, `test_date`, `created_at`, `updated_at`) VALUES
(1, 'Academic Session 2026-27', '2026-27', '2026-07-01', '2027-06-30', 1, 'active', NULL, NULL, NULL, '2026-06-15 10:00:00', '2026-12-27 10:00:00'),
(2, 'Academic Session 2027-28', '2027-28', '2027-07-01', '2028-06-30', 0, 'upcoming', NULL, NULL, NULL, '2026-12-10 09:30:00', '2026-12-27 10:00:00'),
(3, 'Academic Session 2025-26', '2025-26', '2025-07-01', '2026-06-30', 0, 'archived', 'academic-archives/session_2025_26.pdf', '2026-06-30 23:55:00', NULL, '2025-06-15 10:00:00', '2026-06-30 23:55:00'),
(4, 'Academic Session 2024-25', '2024-25', '2024-07-01', '2025-06-30', 0, 'archived', 'academic-archives/session_2024_25.pdf', '2025-06-30 23:55:00', NULL, '2024-06-15 10:00:00', '2025-06-30 23:55:00');

-- --------------------------------------------------------

--
-- Table structure for table `achievements`
--

CREATE TABLE `achievements` (
  `id` int(11) NOT NULL,
  `achievement_key` varchar(50) NOT NULL,
  `title` varchar(100) NOT NULL,
  `description` varchar(255) NOT NULL,
  `icon` varchar(50) NOT NULL,
  `xp_reward` int(11) NOT NULL DEFAULT 0,
  `coin_reward` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `achievements`
--

INSERT INTO `achievements` (`id`, `achievement_key`, `title`, `description`, `icon`, `xp_reward`, `coin_reward`) VALUES
(1, 'first_victory', 'First Victory', 'Complete your first quiz.', 'bi-joystick', 100, 50),
(2, 'perfect_accuracy', 'Perfect Accuracy', 'Get 100% on a quiz.', 'bi-bullseye', 300, 150),
(3, 'consistency_award', 'Consistency Award', 'Complete 5 quizzes regularly.', 'bi-lightning-charge', 250, 100),
(4, '7_day_streak', '7-Day Streak', 'Learn 7 days continuously.', 'bi-calendar-heart', 500, 250),
(5, 'battle_won', 'Battle Hardened', 'Win your first head-to-head battle.', 'bi-shield-check', 100, 50),
(6, 'concept_mastery', 'Concept Mastery', 'Reach 80% mastery in a subject.', 'bi-mortarboard', 500, 200),
(7, 'speed_solver', 'Speed Solver', 'Achieve 90% accuracy with an efficient completion time.', 'bi-stopwatch', 350, 175),
(8, 'comeback_achievement', 'Comeback Kid', 'Improve your score by 25 percentage points on a retake.', 'bi-arrow-up-right-circle', 600, 300),
(9, 'revision_master', 'Revision Master', 'Complete a quiz three times to strengthen recall.', 'bi-journal-check', 400, 200),
(10, 'mastery_collector', 'Mastery Collector', 'Master three subjects at 80% or higher.', 'bi-collection-fill', 1000, 500);

-- --------------------------------------------------------

--
-- Table structure for table `ai_chats`
--

CREATE TABLE `ai_chats` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `role` enum('user','assistant') NOT NULL,
  `content` mediumtext NOT NULL,
  `topic` varchar(60) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ai_chats`
--

INSERT INTO `ai_chats` (`id`, `user_id`, `role`, `content`, `topic`, `created_at`) VALUES
(15, 2, 'user', 'Give me high-yield revision notes and formulas on Photosynthesis', 'summary', '2026-10-30 15:31:34'),
(16, 2, 'assistant', '## 📚 High‑Yield Revision Notes: **Photosynthesis**  \n\n---\n\n### 1️⃣ Core Definition  \n**Photosynthesis** – the process by which green plants, algae, and some bacteria convert **light energy** into **chemical energy** (glucose) while releasing **oxygen** as a by‑product.\n\n> **Overall:**  \n> \\[\n> \\color{green}{6CO_2 + 6H_2O \\xrightarrow{\\text{light}} C_6H_{12}O_6 + 6O_2}\n> \\]\n\n---\n\n### 2️⃣ Key Concepts & Formulas  \n\n| Concept | Key Points | Essential Formula / Reaction |\n|---------|------------|------------------------------|\n| **Chloroplast Structure** | • Thylakoid membranes (site of light reactions) <br>• Stroma (site of Calvin cycle) | — |\n| **Light‑Dependent Reactions** (occurs in thylakoids) | • Light → **excites electrons** in **Photosystem II** → water split (photolysis) → O₂ released <br>• Electrons flow to **Photosystem I**, reducing NADP⁺ → **NADPH** <br>• H⁺ gradient drives **ATP synthase** → **ATP** (photophosphorylation) | \\[\n\\begin{aligned}\n\\text{H}_2\\text{O} &\\xrightarrow{\\text{light}} 2\\text{O}_2 + 4\\text{H}^+ + 4e^- \\\\\n\\text{ADP} + \\text{P}_i &\\xrightarrow{\\text{chemiosmosis}} \\text{ATP} \\\\\n\\text{NADP}^+ + 2e^- + H^+ &\\rightarrow \\text{NADPH}\n\\end{aligned}\n\\] |\n| **Calvin‑Benson Cycle** (light‑independent) | • Takes place in the **stroma** <br>• Uses **CO₂**, **ATP**, **NADPH** to make **G3P** (glyceraldehyde‑3‑phosphate) <br>• Every 3 CO₂ → 1 G3P; 6 G3P → 1 glucose | \\[\n3 \\, \\text{CO}_2 + 9 \\, \\text{ATP} + 6 \\, \\text{NADPH} \\;\\rightarrow\\; G3P + 9 \\, \\text{ADP} + 8 \\, \\text{P}_i + 6 \\, \\text{NADP}^+\n\\] |\n| **Overall Energy Balance** | • **6 photons** (≈ 8–12) per O₂ evolved (depends on wavelength) <br>• Net **ATP:** 18 mol, **NADPH:** 12 mol per 6 CO₂ | \\[\n\\text{Light Reactions: } \\; 12 \\, \\text{H}_2\\text{O} + 12 \\, \\text{photons} \\rightarrow 6 \\, \\text{O}_2 + 24 \\, \\text{H}^+ + 24 \\, e^- \\\\\n\\text{Calvin Cycle: } \\; 6 \\, \\text{CO}_2 + 24 \\, \\text{H}^+ + 24 \\, e^- + 18 \\, \\text{ADP} + 18 \\, P_i \\rightarrow C_6H_{12}O_6 + 18 \\, \\text{ATP} + 6 \\, \\text{O}_2\n\\] |\n| **Factors Influencing Rate** | • **Light intensity** – up to saturation <br>• **CO₂ concentration** – up to saturation <br>• **Temperature** – optimum ~25 °C (C₃) / 35 °C (C₄) <br>• **Water availability** – stomatal closure reduces CO₂ intake | — |\n| **C₃ vs. C₄ Pathways** | • **C₃** (Calvin) – most plants; photorespiration wasteful at high temps <br>• **C₄** – spatial separation (mesophyll → bundle‑sheath); reduces photorespiration | — |\n\n#### Quick‑Recall Formula Sheet (use in exams)\n\n```text\nOverall photosynthesis:\n6 CO₂ + 6 H₂O  →  C₆H₁₂O₆ + 6 O₂      (ΔH ≈ +2800 kJ)\n\nLight‑dependent (per 2 H₂O split):\n2 H₂O + 2 photons → O₂ + 4 H⁺ + 4 e⁻\n\nATP from photophosphorylation:\nADP + Pᵢ + H⁺ (gradient) → ATP\n\nCalvin cycle (per 3 CO₂):\n3 CO₂ + 9 ATP + 6 NADPH → G3P + 9 ADP + 8 Pᵢ + 6 NADP⁺\n\nNet per 6 CO₂ (glucose):\n6 CO₂ + 12 H₂O + 18 ATP + 12 NADPH → C₆H₁₂O₆ + 6 O₂ + 18 ADP + 18 Pᵢ + 12 NADP⁺\n```\n\n---\n\n### 3️⃣ Common Exam Pitfalls & Mistakes to Avoid  \n\n| Pitfall | Why It Happens | How to Avoid |\n|---------|----------------|--------------|\n| **Confusing the two photosystems** | Both are called “Photosystem I/II” → mix up electron flow | **Mnemonic:** *“Water → PS II → electron transport → PS I → NADPH.”* |\n| **Omitting the water‑splitting step** | Focus on CO₂ fixation only | Remember **photolysis** produces O₂, H⁺, e⁻ – always write it in light‑reaction equations. |\n| **Wrong stoichiometry for ATP/NADPH** | Numbers differ between textbooks (12 photons vs. 8‑12) | Use the **standard exam values:** **18 ATP** and **12 NADPH** per glucose (or 9 ATP/6 NADPH per 3 CO₂). |\n| **Mixing up C₃ & C₄ pathways** | Both are “photosynthesis” | Label clearly: **C₃ = Calvin**, **C₄ = Hatch‑Slack (mesophyll → bundle sheath)**. |\n| **Forgetting limiting factors** | Only light mentioned in many notes | In short answer questions, list **light, CO₂, temperature, water** and note saturation points. |\n| **Writing the overall equation backward** | “Glucose + O₂ → CO₂ + H₂O” (respiration) instead of photosynthesis | Write **CO₂ + H₂O → Glucose + O₂**; add **“← (light energy)”** if asked. |\n| **Neglecting the role of chlorophyll** | Focus on reactions only | Mention **chlorophyll a (primary) & b (accessory)** absorb **red & blue** light; **λmax ≈ 680 nm (PS II) & 700 nm (PS I).** |\n\n---\n\n### 🎯 Quick Revision Checklist  \n\n- ☐ **Define** photosynthesis in one sentence.  \n- ☐ **Draw** a labelled chloroplast showing thylakoid & stroma.  \n- ☐ **Write** the overall balanced equation.  \n- ☐ **List** the two photosystems and the main products of each light‑dependent reaction.  \n- ☐ **Summarise** the Calvin cycle steps (carboxylation, reduction, regeneration).  \n- ☐ **State** the net ATP & NADPH required per glucose.  \n- ☐ **Identify** 3 factors that affect the rate and give a short explanation for each.  \n- ☐ **Distinguish** C₃ vs. C₄ plants in one line.  \n\nKeep this sheet handy – a quick glance before the exam will jog your memory and boost confidence. Good luck, you’ve got this! 🚀', 'summary', '2026-10-30 15:31:34'),
(17, 2, 'user', 'in gujarati laugueage plese', 'summary', '2026-10-30 15:32:28'),
(18, 2, 'assistant', '## 📚 **Photosynthesis (પ્રકાશસંશ્લેષણ) – ઉચ્ચ ગુણવત્તાની પુનરાવર્તન નોંધો**  \n\n---\n\n### 1️⃣ **મૂળ વ્યાખ્યા  \n**  \n**પ્રકાશસંશ્લેષણ** એ એવી પ્રક્રિયા છે જેના દ્વારા હરિયાળી છોડ, શૈવાળ અને કેટલીક બેક્ટેરિયા **પ્રકાશ ઊર્જા** ને **રાસાયણિક ઊર્જા (ગ્લૂકોઝ)** માં રૂપાંતરિત કરે છે અને **ઓક્સિજન** છોડે છે.  \n\n> **સર્વસામાન્ય સમીકરણ**  \n> \\[\n> \\color{green}{6CO_2 + 6H_2O \\xrightarrow{\\text{પ્રકાશ}} C_6H_{12}O_6 + 6O_2}\n> \\]\n\n---\n\n### 2️⃣ **મુખ્ય વિચાર અને સૂત્રો**  \n\n| **વિષય** | **મુખ્ય મુદ્દા** | **મહત્વપૂર્ણ સમીકરણ / સૂત્ર** |\n|----------|----------------|------------------------------|\n| **ક્લોરોપ્લાસ્ટનું બંધારણ** | • થાયલાકોઇડ મેમ્બરેન (પ્રકાશ પ્રતિક્રિયા) <br>• સ્ટ્રોમા (કલ્વિન ચક્ર) | — |\n| **પ્રકાશ-નિર્ભર પ્રતિક્રિયાઓ** (થાયલાકોઇડ) | • પ્રકાશ → **Photosystem II** માં ઇલેક્ટ્રોન ઉતેજિત <br>• પાણીનું ફોટોલિસિસ → O₂ છોડે છે <br>• ઇલેક્ટ્રોન **Photosystem I** માં જાય → **NADPH** બનાવે છે <br>• H⁺ ગ્રેડિયન્ટ → **ATP synthase** → **ATP** (ફોટોફોસ્ફોરિલેશન) | \\[\n\\begin{aligned}\n\\text{H}_2\\text{O} &\\xrightarrow{\\text{પ્રકાશ}} 2\\text{O}_2 + 4\\text{H}^+ + 4e^- \\\\\n\\text{ADP} + \\text{P}_i &\\xrightarrow{\\text{કેમિઓસ્મોસિસ}} \\text{ATP} \\\\\n\\text{NADP}^+ + 2e^- + H^+ &\\rightarrow \\text{NADPH}\n\\end{aligned}\n\\] |\n| **કલ્વિન‑બેન્સન ચક્ર** (પ્રકાશ‑અસંબંધિત) | • સ્ટ્રોમામાં થાય છે <br>• **CO₂**, **ATP**, **NADPH** નો ઉપયોગ કરીને **G3P** (ગ્લિસરલ્ડેઝ‑3‑ફોસ્ફેટ) બને છે <br>• 3 CO₂ → 1 G3P ; 6 G3P → 1 ગ્લૂકોઝ | \\[\n3 \\, \\text{CO}_2 + 9 \\, \\text{ATP} + 6 \\, \\text{NADPH} \\;\\rightarrow\\; G3P + 9 \\, \\text{ADP} + 8 \\, \\text{P}_i + 6 \\, \\text{NADP}^+\n\\] |\n| **ઊર્જા સંતુલન (સામાન્ય)** | • 6 ફોટોન્સ (≈ 8–12) પ્રત્યેક O₂ માટે <br>• નેટ **ATP** = 18 મોલ, **NADPH** = 12 મોલ (6 CO₂ માટે) | \\[\n\\text{Light Reactions: } 12 \\, \\text{H}_2\\text{O} + 12 \\, \\text{photons} \\rightarrow 6 \\, \\text{O}_2 + 24 \\, \\text{H}^+ + 24 \\, e^-\n\\] |\n| **પ્રકાશસંશ્લેષણની દરને અસર કરતા ઘટકો** | • **પ્રકાશ તીવ્રતા** – Saturation સુધી વધે છે <br>• **CO₂浓度** – Saturation સુધી વધે છે <br>• **તાપમાન** – C₃ માટે ~25 °C, C₄ માટે ~35 °C <br>• **પાણીની ઉપલબ્ધિ** – બંધ સ્ટોમાટા CO₂ ની આવક ઘટાડે છે | — |\n| **C₃ vs. C₄ માર્ગ** | • **C₃** – કલ્વિન ચક્ર, ઉચ્ચ તાપમાને ફોટોરેસ્પિરેશન (વેડ) થાય છે <br>• **C₄** – મેઝોપ્લાસ્ટ → બન્ડલ‑શીથ, ફોટોરેસ્પિરેશન ઓછી થાય છે | — |\n\n#### **ઝડપી સ્મરણસૂત્ર (Exam‑Ready)**\n```text\nOverall:\n6 CO₂ + 6 H₂O  →  C₆H₁₂O₆ + 6 O₂      (ΔH ≈ +2800 kJ)\n\nLight‑dependent (per 2 H₂O split):\n2 H₂O + 2 photons → O₂ + 4 H⁺ + 4 e⁻\n\nATP synthesis:\nADP + Pᵢ + H⁺ (gradient) → ATP\n\nCalvin cycle (per 3 CO₂):\n3 CO₂ + 9 ATP + 6 NADPH → G3P + 9 ADP + 8 Pᵢ + 6 NADP⁺\n\nNet per 6 CO₂ (one glucose):\n6 CO₂ + 12 H₂O + 18 ATP + 12 NADPH → C₆H₁₂O₆ + 6 O₂ + 18 ADP + 18 Pᵢ + 12 NADP⁺\n```\n\n---\n\n### 3️⃣ **સામાન્ય પરીક્ષા ભૂલો & ટાળો**  \n\n| **ભૂલ** | **કારણ** | **સુધારો** |\n|----------|-----------|------------|\n| **Photosystem I અને II ગૂંચવણ** | નામો સમાન, ઇલેક્ટ્રોન પ્રવાહને ભૂલવું | **મ્નેમોનિક:** *“Water → PS II → transport → PS I → NADPH.”* |\n| **પાણી‑વિગડન પગલું છોડી દેવું** | CO₂‑ફિક્સેશન પર જ ધ્યાન | **પ્રત્યેક લાઇટ‑રિએકશન સમીકરણમાં** *Photolysis* (H₂O → O₂ + H⁺ + e⁻) લખો. |\n| **ATP/NADPH ની ગલત સ્ટોઇકિયોમેટ્રી** | textbook મુજબ અલગ‑અલગ મૂલ્યો | પરીક્ષામાં **18 ATP** + **12 NADPH** per glucose (અથવા 9 ATP/6 NADPH per 3 CO₂) ઉપયોગમાં લો. |\n| **C₃ અને C₄ ને મિક્સ કરવી** | બંને “photosynthesis” હોવાને કારણે | સ્પષ્ટ રીતે **C₃ = કલ્વિન**, **C₄ = હેચ‑સ્લેક** લખો. |\n| **મર્યાદા ઘટકો ન ઉલ્લેખ કરવી** | માત્ર “પ્રકાશ” જ લખી દેવું | **પ્રકાશ, CO₂, તાપમાન, પાણી** – ચારેય સૂચવો અને સંક્ષિપ્ત કારણ આપો. |\n| **સર્વસામાન્ય સમીકરણ પાછળથી લખવું** | Respiration (Glucose + O₂) સાથે ગૂંચવણ | **CO₂ + H₂O → Glucose + O₂** લખો, અને *(પ્રકાશ ઊર્જા)* સાથે ચિહ્નિત કરો. |\n| **ક્લોરોફિલનું કાર્ય ભૂલવું** | માત્ર પ્રતિક્રિયાઓ પર ધ્યાન | **ક્લોરોફિલ a (મુખ્ય) & b (સહાયક)** – **લાલ અને નિલો‑નિલો** પ્રકાશ શોષે છે, λmax ≈ 680 nm (PS II) અને 700 nm (PS I). |  \n\n---\n\n### 🎯 **ઝડપી પુનરાવર્તન ચેકલિસ્ટ**  \n\n- ☐ **Photosynthesis** ને એક વાક્યમાં વ્યાખ્યાયિત કરો.  \n- ☐ **ક્લોરોપ્લાસ્ટ**નું લેબલડ આકાર દોરો (થાયલાકોઇડ & સ્ટ્રોમા).  \n- ☐ **સામાન્ય સમીકરણ** સાચી રીતે લખો.  \n- ☐ **Photosystem II** અને **Photosystem I**નાં મુખ્ય ઉત્પાદનો યાદ કરો.  \n- ☐ **Calvin Cycle**નાં ત્રણ મુખ્ય તબક્કા (કાર્બોક્સિલેશન, રિડક્શન, રીજનરેશન) યાદ કરો.  \n- ☐ **Net ATP** અને **NADPH** ની આવશ્યકતા per glucose નોંધો.  \n- ☐ દરને અસર કરતા **3 મુખ્ય પરિબળો** જણાવો.  \n- ☐ **C₃** અને **C₄** છોડ વચ્ચે એક લાઇનમાં ફરક જણાવો.  \n\nઆ નોંધોનું નિયમિત પુનરાવર્તન કરો – તમે પરીક્ષામાં નિશ્ચિત રીતે શ્રેષ્ઠ પ્રદર્શન કરશો! 🚀  \n\n**તમને સફળતા માટે શુભેચ્છાઓ!** 🌟', 'summary', '2026-10-30 15:32:28'),
(21, 15, 'user', 'Explain question #104', 'explain-answer', '2026-12-12 11:54:15'),
(22, 15, 'assistant', '**Why A is correct**  \nIn March 2022 France passed a law that makes it a criminal offense to create or spread deep‑fake videos that portray politicians saying or doing things they never did, if the content is intended to influence an election. It was the first country to embed such a penalty directly into its election code.\n\n**Why your answer was not correct**  \nYou didn’t pick any option, so you missed the chance to show your knowledge. The question expects you to identify the country that took this pioneering step—France.\n\n**Tip to remember**  \nThink of France’s recent push for “digital sovereignty” and its 2022 “anti‑deep‑fake” amendment—*France = First* in election‑law deep‑fake bans. Keep that association handy for future quizzes!', 'explain-answer', '2026-12-12 11:54:15'),
(23, 59, 'user', 'Explain prepared statements in PHP MySQLi with an example.', 'PHP', '2026-11-06 19:10:00'),
(24, 59, 'assistant', 'Prepared statements separate SQL syntax from user input using `?` placeholders and `bind_param()`, preventing SQL injection attacks even on untrusted strings.', 'PHP', '2026-11-06 19:10:04'),
(25, 54, 'user', 'Difference between INNER JOIN and LEFT JOIN in SQL?', 'DBMS', '2026-10-12 20:05:00'),
(26, 54, 'assistant', 'INNER JOIN returns only matching rows from both tables. LEFT JOIN returns every row from the left table plus matches from the right (filling unmatched columns with NULL).', 'DBMS', '2026-10-12 20:05:03'),
(27, 65, 'user', 'What is time complexity of Dijkstra with a min-heap?', 'DSA', '2025-11-14 18:20:00'),
(28, 65, 'assistant', 'Using a binary min-heap adjacency list, Dijkstra runs in O((V + E) log V) time for non-negative edge weights.', 'DSA', '2025-11-14 18:20:04'),
(29, 55, 'user', 'State the difference between Otto and Diesel cycle heat addition.', 'Thermo', '2026-03-18 17:40:00'),
(30, 55, 'assistant', 'In an Otto cycle, heat is added at constant volume; in an ideal Diesel cycle, heat is added at constant pressure.', 'Thermo', '2026-03-18 17:40:05'),
(31, 47, 'user', 'Why do C arrays start at index 0?', 'C', '2026-08-22 15:12:00'),
(32, 47, 'assistant', 'Array subscripts represent memory offsets from the base pointer (`*(arr + i)`), so the first element has offset 0.', 'C', '2026-08-22 15:12:03'),
(33, 61, 'user', 'Give a quick summary of Docker image vs container.', 'DevOps', '2026-12-10 21:00:00'),
(34, 61, 'assistant', 'A Docker image is an immutable blueprint containing code and dependencies; a container is a running instance of that image.', 'DevOps', '2026-12-10 21:00:04'),
(35, 63, 'user', 'How to prepare for technical diploma placement interviews?', 'Career', '2025-05-18 18:00:00'),
(36, 63, 'assistant', 'Review core CS fundamentals (SQL, OOP, OS, Networking), practice timed quizzes, and carry verified project & QuizCraft certificates.', 'Career', '2025-05-18 18:00:05'),
(37, 57, 'user', 'Explain HTTP 401 vs 403 status codes.', 'APIs', '2026-12-19 19:45:00'),
(38, 57, 'assistant', '401 Unauthorized means missing or invalid credentials (not logged in). 403 Forbidden means authenticated but lacking permission for the resource.', 'APIs', '2026-12-19 19:45:03');

-- --------------------------------------------------------

--
-- Table structure for table `ai_daily_usage`
--

CREATE TABLE `ai_daily_usage` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `usage_date` date NOT NULL,
  `questions_used` int(11) NOT NULL DEFAULT 0,
  `bonus_questions` int(11) NOT NULL DEFAULT 0,
  `is_unlimited` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ai_daily_usage`
--

INSERT INTO `ai_daily_usage` (`id`, `user_id`, `usage_date`, `questions_used`, `bonus_questions`, `is_unlimited`) VALUES
(1, 11, '2026-10-30', 8, 0, 0),
(8, 2, '2026-10-30', 2, 0, 0),
(11, 1, '2026-12-11', 0, 0, 1),
(12, 15, '2026-12-12', 1, 0, 0),
(13, 59, '2026-11-06', 6, 0, 1),
(14, 59, '2026-12-26', 4, 2, 1),
(15, 54, '2026-10-12', 5, 0, 0),
(16, 65, '2025-11-14', 8, 2, 0),
(17, 55, '2026-03-18', 3, 0, 0),
(18, 47, '2026-08-22', 4, 1, 0),
(19, 61, '2026-12-10', 7, 0, 1),
(20, 57, '2026-12-19', 5, 0, 0),
(21, 60, '2026-12-03', 3, 0, 0),
(22, 63, '2025-05-18', 9, 3, 0),
(23, 64, '2025-06-01', 4, 0, 0),
(24, 51, '2026-10-20', 2, 0, 0),
(25, 53, '2026-12-15', 5, 1, 0),
(26, 62, '2026-12-16', 3, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `created_by` int(11) NOT NULL,
  `college_id` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `semester_id` int(11) DEFAULT NULL,
  `division_id` int(11) DEFAULT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `priority` enum('low','normal','high','mandatory') NOT NULL DEFAULT 'normal',
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `status` enum('draft','published','archived') NOT NULL DEFAULT 'published',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `title`, `message`, `created_by`, `college_id`, `department_id`, `semester_id`, `division_id`, `subject_id`, `priority`, `start_date`, `end_date`, `status`, `created_at`) VALUES
(1, 'Submission Date', 'St 30/10/2026', 5, 1, 2, NULL, NULL, NULL, 'mandatory', NULL, NULL, 'published', '2026-10-30 15:37:44'),
(2, 'PHP & MySQL Lab Assessment', 'Sem 5 students: Attempt the PHP & MySQL Fundamentals quiz in your Student Hub.', 30, 1, 1, NULL, NULL, NULL, 'normal', NULL, NULL, 'published', '2026-12-11 18:22:19'),
(3, '2024-25 Academic Archive Published', 'The complete 2024-25 academic session report has been archived to PDF for alumni verification.', 1, 1, NULL, NULL, NULL, NULL, 'normal', '2025-07-01 09:00:00', '2025-07-31 23:59:00', 'archived', '2025-07-01 09:00:00'),
(4, '2025-26 Final Results & Alumni Certificates', 'Graduating Batch 2026 can now download verified PDF graduation reports and tournament certificates.', 1, 1, NULL, 6, NULL, NULL, 'high', '2026-06-25 10:00:00', '2026-07-25 23:59:00', 'archived', '2026-06-25 10:00:00'),
(5, 'Mandatory: Screen & Webcam Proctoring Policy', 'All Sem 4–6 final exams require screen-share permission and active webcam motion monitoring.', 1, 1, NULL, NULL, NULL, NULL, 'mandatory', '2026-11-01 09:00:00', '2027-03-31 23:59:00', 'published', '2026-11-01 09:00:00'),
(6, 'PHP & MySQLi Practical Viva Dates', 'Submit completed QuizCraft practical logs before the viva window closes.', 30, 1, 1, 5, NULL, NULL, 'high', '2026-12-15 09:00:00', '2027-01-10 23:59:00', 'published', '2026-12-15 09:00:00'),
(7, 'IT Cloud DevOps Workshop', 'Hands-on Docker and CI/CD session scheduled for IT Sem 3 and Sem 5 students.', 45, 1, 3, NULL, NULL, NULL, 'normal', '2026-12-20 10:00:00', '2027-01-15 18:00:00', 'published', '2026-12-20 10:00:00'),
(8, 'Mechanical Lab Safety Briefing', 'Mandatory briefing before CNC Machining practical exams.', 46, 1, 4, 5, NULL, NULL, 'high', '2026-12-22 09:00:00', '2027-01-20 18:00:00', 'published', '2026-12-22 09:00:00'),
(9, 'Upcoming: Even Semester Orientation (Jan 2027)', 'Sem 2, Sem 4 and Sem 6 classes resume on 4 January 2027. Check your updated timetable.', 1, 1, NULL, NULL, NULL, NULL, 'mandatory', '2027-01-01 08:00:00', '2027-01-15 23:59:00', 'published', '2026-12-26 12:00:00'),
(10, 'Annual Inter-Dept Cup 2027 Registration', 'Register before 10 February 2027 to compete in the inter-department knockout championship!', 1, 1, NULL, NULL, NULL, NULL, 'high', '2027-01-15 09:00:00', '2027-02-14 23:59:00', 'published', '2026-12-27 09:00:00'),
(11, 'New Session 2027-28 Calendar Draft', 'Review the upcoming 2027-28 academic session schedule prepared by the Academic Coordinator.', 44, 1, NULL, NULL, NULL, NULL, 'low', '2027-06-15 09:00:00', '2027-07-15 23:59:00', 'draft', '2026-12-27 10:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `answers`
--

CREATE TABLE `answers` (
  `id` int(11) NOT NULL,
  `result_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `user_answer` enum('A','B','C','D') DEFAULT NULL,
  `is_correct` tinyint(1) NOT NULL DEFAULT 0,
  `awarded_marks` decimal(8,2) NOT NULL DEFAULT 0.00,
  `marks_possible` decimal(8,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `answers`
--

INSERT INTO `answers` (`id`, `result_id`, `question_id`, `user_answer`, `is_correct`, `awarded_marks`, `marks_possible`) VALUES
(43, 7, 48, NULL, 0, 0.00, 4.00),
(44, 7, 49, NULL, 0, 0.00, 4.00),
(45, 7, 50, NULL, 0, 0.00, 4.00),
(46, 7, 51, NULL, 0, 0.00, 4.00),
(47, 7, 52, NULL, 0, 0.00, 4.00),
(48, 8, 23, NULL, 0, 0.00, 1.00),
(49, 8, 24, NULL, 0, 0.00, 1.00),
(50, 8, 25, NULL, 0, 0.00, 1.00),
(51, 8, 26, NULL, 0, 0.00, 1.00),
(52, 8, 27, NULL, 0, 0.00, 1.00),
(53, 9, 23, 'A', 1, 1.00, 1.00),
(54, 9, 24, 'A', 1, 1.00, 1.00),
(55, 9, 25, 'B', 0, 0.00, 1.00),
(56, 9, 26, 'B', 0, 0.00, 1.00),
(57, 9, 27, 'A', 0, 0.00, 1.00),
(73, 13, 58, 'D', 0, 0.00, 3.00),
(74, 13, 59, 'A', 0, 0.00, 3.00),
(75, 13, 60, 'B', 0, 0.00, 3.00),
(76, 13, 61, 'A', 0, 0.00, 3.00),
(77, 13, 62, 'A', 1, 3.00, 3.00),
(108, 20, 83, 'C', 1, 1.00, 1.00),
(109, 20, 84, 'C', 1, 1.00, 1.00),
(110, 20, 85, 'A', 1, 1.00, 1.00),
(111, 20, 86, 'B', 1, 1.00, 1.00),
(112, 20, 87, 'D', 1, 1.00, 1.00),
(113, 21, 83, 'C', 1, 1.00, 1.00),
(114, 21, 84, 'C', 1, 1.00, 1.00),
(115, 21, 85, 'A', 1, 1.00, 1.00),
(116, 21, 86, 'B', 1, 1.00, 1.00),
(117, 21, 87, 'A', 0, 0.00, 1.00),
(118, 22, 83, 'C', 1, 1.00, 1.00),
(119, 22, 84, 'A', 0, 0.00, 1.00),
(120, 22, 85, 'B', 0, 0.00, 1.00),
(121, 22, 86, 'A', 0, 0.00, 1.00),
(122, 22, 87, 'A', 0, 0.00, 1.00),
(123, 23, 88, 'B', 1, 1.00, 1.00),
(124, 23, 89, 'A', 1, 1.00, 1.00),
(125, 23, 90, 'C', 1, 1.00, 1.00),
(126, 23, 91, 'B', 1, 1.00, 1.00),
(127, 23, 92, 'A', 0, 0.00, 1.00),
(128, 24, 88, 'B', 1, 1.00, 1.00),
(129, 24, 89, 'A', 1, 1.00, 1.00),
(130, 24, 90, 'C', 1, 1.00, 1.00),
(131, 24, 91, 'B', 1, 1.00, 1.00),
(132, 24, 92, 'C', 1, 1.00, 1.00),
(133, 25, 93, 'B', 1, 1.00, 1.00),
(134, 25, 94, 'C', 1, 1.00, 1.00),
(135, 25, 95, 'A', 1, 1.00, 1.00),
(136, 25, 96, 'B', 1, 1.00, 1.00),
(137, 25, 97, 'A', 0, 0.00, 1.00),
(138, 26, 58, NULL, 0, 0.00, 3.00),
(139, 26, 59, NULL, 0, 0.00, 3.00),
(140, 26, 60, NULL, 0, 0.00, 3.00),
(141, 26, 61, NULL, 0, 0.00, 3.00),
(142, 26, 62, NULL, 0, 0.00, 3.00),
(143, 27, 58, NULL, 0, 0.00, 3.00),
(144, 27, 59, NULL, 0, 0.00, 3.00),
(145, 27, 60, NULL, 0, 0.00, 3.00),
(146, 27, 61, NULL, 0, 0.00, 3.00),
(147, 27, 62, NULL, 0, 0.00, 3.00),
(148, 28, 58, 'A', 0, 0.00, 3.00),
(149, 28, 59, NULL, 0, 0.00, 3.00),
(150, 28, 60, NULL, 0, 0.00, 3.00),
(151, 28, 61, NULL, 0, 0.00, 3.00),
(152, 28, 62, NULL, 0, 0.00, 3.00),
(153, 29, 58, NULL, 0, 0.00, 3.00),
(154, 29, 59, NULL, 0, 0.00, 3.00),
(155, 29, 60, NULL, 0, 0.00, 3.00),
(156, 29, 61, NULL, 0, 0.00, 3.00),
(157, 29, 62, NULL, 0, 0.00, 3.00),
(158, 30, 58, NULL, 0, 0.00, 3.00),
(159, 30, 59, NULL, 0, 0.00, 3.00),
(160, 30, 60, NULL, 0, 0.00, 3.00),
(161, 30, 61, NULL, 0, 0.00, 3.00),
(162, 30, 62, NULL, 0, 0.00, 3.00),
(163, 31, 58, NULL, 0, 0.00, 3.00),
(164, 31, 59, NULL, 0, 0.00, 3.00),
(165, 31, 60, NULL, 0, 0.00, 3.00),
(166, 31, 61, NULL, 0, 0.00, 3.00),
(167, 31, 62, NULL, 0, 0.00, 3.00),
(168, 32, 58, 'A', 0, 0.00, 3.00),
(169, 32, 59, NULL, 0, 0.00, 3.00),
(170, 32, 60, NULL, 0, 0.00, 3.00),
(171, 32, 61, NULL, 0, 0.00, 3.00),
(172, 32, 62, NULL, 0, 0.00, 3.00),
(173, 33, 103, 'D', 0, 0.00, 5.00),
(174, 33, 104, NULL, 0, 0.00, 5.00),
(175, 34, 103, 'C', 0, 0.00, 5.00),
(176, 34, 104, 'C', 0, 0.00, 5.00),
(177, 35, 93, 'B', 1, 1.00, 1.00),
(178, 35, 94, 'A', 0, 0.00, 1.00),
(179, 35, 95, 'A', 1, 1.00, 1.00),
(180, 35, 96, 'C', 0, 0.00, 1.00),
(181, 35, 97, 'A', 0, 0.00, 1.00),
(182, 36, 98, 'B', 1, 3.00, 3.00),
(183, 36, 99, 'C', 1, 3.00, 3.00),
(184, 36, 100, 'C', 0, 0.00, 3.00),
(185, 36, 101, 'A', 0, 0.00, 3.00),
(186, 36, 102, 'B', 0, 0.00, 3.00),
(187, 37, 98, 'C', 0, 0.00, 3.00),
(188, 37, 99, 'A', 0, 0.00, 3.00),
(189, 37, 100, 'B', 0, 0.00, 3.00),
(190, 37, 101, 'C', 1, 3.00, 3.00),
(191, 37, 102, 'A', 1, 3.00, 3.00),
(192, 38, 98, 'B', 1, 3.00, 3.00),
(193, 38, 99, NULL, 0, 0.00, 3.00),
(194, 38, 100, NULL, 0, 0.00, 3.00),
(195, 38, 101, NULL, 0, 0.00, 3.00),
(196, 38, 102, NULL, 0, 0.00, 3.00),
(197, 39, 98, 'A', 0, 0.00, 3.00),
(198, 39, 99, 'D', 0, 0.00, 3.00),
(199, 39, 100, 'A', 0, 0.00, 3.00),
(200, 39, 101, 'B', 0, 0.00, 3.00),
(201, 39, 102, 'C', 0, 0.00, 3.00),
(202, 40, 105, 'B', 1, 5.00, 5.00),
(203, 40, 106, 'A', 1, 5.00, 5.00),
(204, 40, 107, 'C', 1, 5.00, 5.00),
(205, 40, 108, 'B', 1, 5.00, 5.00),
(206, 40, 109, 'C', 1, 5.00, 5.00),
(207, 41, 115, 'C', 1, 5.00, 5.00),
(208, 41, 116, 'C', 1, 5.00, 5.00),
(209, 41, 117, 'B', 1, 5.00, 5.00),
(210, 41, 118, 'B', 1, 5.00, 5.00),
(211, 41, 119, 'B', 0, 0.00, 5.00),
(212, 42, 105, 'B', 1, 5.00, 5.00),
(213, 42, 106, 'A', 1, 5.00, 5.00),
(214, 42, 107, 'C', 1, 5.00, 5.00),
(215, 42, 108, 'B', 1, 5.00, 5.00),
(216, 42, 109, 'D', 0, 0.00, 5.00),
(217, 43, 105, 'B', 1, 5.00, 5.00),
(218, 43, 106, 'A', 1, 5.00, 5.00),
(219, 43, 107, 'C', 1, 5.00, 5.00),
(220, 43, 108, 'B', 1, 5.00, 5.00),
(221, 43, 109, 'C', 1, 5.00, 5.00),
(222, 44, 105, 'B', 1, 5.00, 5.00),
(223, 44, 106, 'A', 1, 5.00, 5.00),
(224, 44, 107, 'C', 1, 5.00, 5.00),
(225, 44, 108, 'B', 1, 5.00, 5.00),
(226, 44, 109, 'D', 0, 0.00, 5.00),
(227, 45, 110, 'B', 1, 5.00, 5.00),
(228, 45, 111, 'B', 1, 5.00, 5.00),
(229, 45, 112, 'B', 1, 5.00, 5.00),
(230, 45, 113, 'C', 1, 5.00, 5.00),
(231, 45, 114, 'A', 1, 5.00, 5.00),
(232, 46, 110, 'B', 1, 5.00, 5.00),
(233, 46, 111, 'B', 1, 5.00, 5.00),
(234, 46, 112, 'B', 1, 5.00, 5.00),
(235, 46, 113, 'C', 1, 5.00, 5.00),
(236, 46, 114, 'B', 0, 0.00, 5.00),
(237, 47, 110, 'B', 1, 5.00, 5.00),
(238, 47, 111, 'B', 1, 5.00, 5.00),
(239, 47, 112, 'B', 1, 5.00, 5.00),
(240, 47, 113, 'C', 1, 5.00, 5.00),
(241, 47, 114, 'B', 0, 0.00, 5.00),
(242, 48, 110, 'B', 1, 5.00, 5.00),
(243, 48, 111, 'B', 1, 5.00, 5.00),
(244, 48, 112, 'B', 1, 5.00, 5.00),
(245, 48, 113, 'C', 1, 5.00, 5.00),
(246, 48, 114, 'A', 1, 5.00, 5.00),
(247, 49, 110, 'B', 1, 5.00, 5.00),
(248, 49, 111, 'B', 1, 5.00, 5.00),
(249, 49, 112, 'B', 1, 5.00, 5.00),
(250, 49, 113, 'D', 0, 0.00, 5.00),
(251, 49, 114, 'B', 0, 0.00, 5.00),
(252, 50, 105, 'B', 1, 5.00, 5.00),
(253, 50, 106, 'A', 1, 5.00, 5.00),
(254, 50, 107, 'C', 1, 5.00, 5.00),
(255, 50, 108, 'B', 1, 5.00, 5.00),
(256, 50, 109, 'D', 0, 0.00, 5.00),
(257, 51, 110, 'B', 1, 5.00, 5.00),
(258, 51, 111, 'B', 1, 5.00, 5.00),
(259, 51, 112, 'B', 1, 5.00, 5.00),
(260, 51, 113, 'C', 1, 5.00, 5.00),
(261, 51, 114, 'B', 0, 0.00, 5.00),
(262, 52, 135, 'B', 1, 5.00, 5.00),
(263, 52, 136, 'B', 1, 5.00, 5.00),
(264, 52, 137, 'B', 1, 5.00, 5.00),
(265, 52, 138, 'C', 1, 5.00, 5.00),
(266, 52, 139, 'C', 0, 0.00, 5.00),
(267, 53, 105, 'B', 1, 5.00, 5.00),
(268, 53, 106, 'A', 1, 5.00, 5.00),
(269, 53, 107, 'C', 1, 5.00, 5.00),
(270, 53, 108, 'B', 1, 5.00, 5.00),
(271, 53, 109, 'D', 0, 0.00, 5.00),
(272, 54, 105, 'B', 1, 5.00, 5.00),
(273, 54, 106, 'A', 1, 5.00, 5.00),
(274, 54, 107, 'C', 1, 5.00, 5.00),
(275, 54, 108, 'B', 1, 5.00, 5.00),
(276, 54, 109, 'D', 0, 0.00, 5.00),
(277, 55, 120, 'B', 1, 5.00, 5.00),
(278, 55, 121, 'C', 1, 5.00, 5.00),
(279, 55, 122, 'C', 1, 5.00, 5.00),
(280, 55, 123, 'B', 1, 5.00, 5.00),
(281, 55, 124, 'C', 1, 5.00, 5.00),
(282, 56, 120, 'B', 1, 5.00, 5.00),
(283, 56, 121, 'C', 1, 5.00, 5.00),
(284, 56, 122, 'C', 1, 5.00, 5.00),
(285, 56, 123, 'B', 1, 5.00, 5.00),
(286, 56, 124, 'D', 0, -0.25, 5.00),
(287, 57, 120, 'B', 1, 5.00, 5.00),
(288, 57, 121, 'C', 1, 5.00, 5.00),
(289, 57, 122, 'C', 1, 5.00, 5.00),
(290, 57, 123, 'B', 1, 5.00, 5.00),
(291, 57, 124, 'D', 0, -0.25, 5.00),
(292, 58, 135, 'B', 1, 5.00, 5.00),
(293, 58, 136, 'B', 1, 5.00, 5.00),
(294, 58, 137, 'B', 1, 5.00, 5.00),
(295, 58, 138, 'C', 1, 5.00, 5.00),
(296, 58, 139, 'C', 0, 0.00, 5.00),
(297, 59, 120, 'B', 1, 5.00, 5.00),
(298, 59, 121, 'D', 0, -0.25, 5.00),
(299, 59, 122, 'D', 0, -0.25, 5.00),
(300, 59, 123, 'C', 0, -0.25, 5.00),
(301, 59, 124, 'D', 0, -0.25, 5.00),
(302, 60, 125, 'B', 1, 5.00, 5.00),
(303, 60, 126, 'B', 1, 5.00, 5.00),
(304, 60, 127, 'C', 1, 5.00, 5.00),
(305, 60, 128, 'C', 1, 5.00, 5.00),
(306, 60, 129, 'B', 1, 5.00, 5.00),
(307, 61, 125, 'B', 1, 5.00, 5.00),
(308, 61, 126, 'B', 1, 5.00, 5.00),
(309, 61, 127, 'C', 1, 5.00, 5.00),
(310, 61, 128, 'C', 1, 5.00, 5.00),
(311, 61, 129, 'C', 0, -0.25, 5.00),
(312, 62, 125, 'B', 1, 5.00, 5.00),
(313, 62, 126, 'B', 1, 5.00, 5.00),
(314, 62, 127, 'C', 1, 5.00, 5.00),
(315, 62, 128, 'C', 1, 5.00, 5.00),
(316, 62, 129, 'C', 0, -0.25, 5.00),
(317, 63, 125, 'B', 1, 5.00, 5.00),
(318, 63, 126, 'B', 1, 5.00, 5.00),
(319, 63, 127, 'C', 1, 5.00, 5.00),
(320, 63, 128, 'D', 0, -0.25, 5.00),
(321, 63, 129, 'C', 0, -0.25, 5.00),
(322, 64, 140, 'B', 1, 5.00, 5.00),
(323, 64, 141, 'B', 1, 5.00, 5.00),
(324, 64, 142, 'C', 1, 5.00, 5.00),
(325, 64, 143, 'B', 1, 5.00, 5.00),
(326, 64, 144, 'C', 1, 5.00, 5.00),
(327, 65, 140, 'B', 1, 5.00, 5.00),
(328, 65, 141, 'B', 1, 5.00, 5.00),
(329, 65, 142, 'C', 1, 5.00, 5.00),
(330, 65, 143, 'B', 1, 5.00, 5.00),
(331, 65, 144, 'D', 0, 0.00, 5.00),
(332, 66, 140, 'B', 1, 5.00, 5.00),
(333, 66, 141, 'B', 1, 5.00, 5.00),
(334, 66, 142, 'C', 1, 5.00, 5.00),
(335, 66, 143, 'B', 1, 5.00, 5.00),
(336, 66, 144, 'C', 1, 5.00, 5.00),
(337, 67, 140, 'B', 1, 5.00, 5.00),
(338, 67, 141, 'B', 1, 5.00, 5.00),
(339, 67, 142, 'C', 1, 5.00, 5.00),
(340, 67, 143, 'B', 1, 5.00, 5.00),
(341, 67, 144, 'C', 1, 5.00, 5.00),
(342, 68, 130, 'C', 1, 5.00, 5.00),
(343, 68, 131, 'C', 1, 5.00, 5.00),
(344, 68, 132, 'B', 1, 5.00, 5.00),
(345, 68, 133, 'B', 1, 5.00, 5.00),
(346, 68, 134, 'C', 0, 0.00, 5.00),
(347, 69, 130, 'C', 1, 5.00, 5.00),
(348, 69, 131, 'C', 1, 5.00, 5.00),
(349, 69, 132, 'B', 1, 5.00, 5.00),
(350, 69, 133, 'B', 1, 5.00, 5.00),
(351, 69, 134, 'B', 1, 5.00, 5.00),
(352, 70, 130, 'C', 1, 5.00, 5.00),
(353, 70, 131, 'C', 1, 5.00, 5.00),
(354, 70, 132, 'B', 1, 5.00, 5.00),
(355, 70, 133, 'C', 0, 0.00, 5.00),
(356, 70, 134, 'C', 0, 0.00, 5.00),
(357, 71, 145, 'C', 1, 5.00, 5.00),
(358, 71, 146, 'B', 1, 5.00, 5.00),
(359, 71, 147, 'C', 1, 5.00, 5.00),
(360, 71, 148, 'A', 1, 5.00, 5.00),
(361, 71, 149, 'C', 0, 0.00, 5.00),
(362, 72, 145, 'C', 1, 5.00, 5.00),
(363, 72, 146, 'B', 1, 5.00, 5.00),
(364, 72, 147, 'C', 1, 5.00, 5.00),
(365, 72, 148, 'A', 1, 5.00, 5.00),
(366, 72, 149, 'C', 0, 0.00, 5.00),
(367, 73, 145, 'C', 1, 5.00, 5.00),
(368, 73, 146, 'B', 1, 5.00, 5.00),
(369, 73, 147, 'C', 1, 5.00, 5.00),
(370, 73, 148, 'A', 1, 5.00, 5.00),
(371, 73, 149, 'B', 1, 5.00, 5.00),
(372, 74, 120, 'B', 1, 5.00, 5.00),
(373, 74, 121, 'D', 0, -0.25, 5.00),
(374, 74, 122, 'D', 0, -0.25, 5.00),
(375, 74, 123, 'C', 0, -0.25, 5.00),
(376, 74, 124, 'D', 0, -0.25, 5.00),
(377, 75, 125, 'B', 1, 5.00, 5.00),
(378, 75, 126, 'C', 0, -0.25, 5.00),
(379, 75, 127, 'D', 0, -0.25, 5.00),
(380, 75, 128, 'D', 0, -0.25, 5.00),
(381, 75, 129, 'C', 0, -0.25, 5.00),
(382, 76, 130, 'C', 1, 5.00, 5.00),
(383, 76, 131, 'C', 1, 5.00, 5.00),
(384, 76, 132, 'B', 1, 5.00, 5.00),
(385, 76, 133, 'B', 1, 5.00, 5.00),
(386, 76, 134, 'C', 0, 0.00, 5.00),
(387, 77, 105, 'B', 1, 5.00, 5.00),
(388, 77, 106, 'A', 1, 5.00, 5.00),
(389, 77, 107, 'C', 1, 5.00, 5.00),
(390, 77, 108, 'B', 1, 5.00, 5.00),
(391, 77, 109, 'D', 0, 0.00, 5.00),
(392, 78, 115, 'C', 1, 5.00, 5.00),
(393, 78, 116, 'C', 1, 5.00, 5.00),
(394, 78, 117, 'B', 1, 5.00, 5.00),
(395, 78, 118, 'C', 0, 0.00, 5.00),
(396, 78, 119, 'B', 0, 0.00, 5.00),
(397, 79, 160, 'B', 1, 5.00, 5.00),
(398, 79, 161, 'B', 1, 5.00, 5.00),
(399, 79, 162, 'C', 1, 5.00, 5.00),
(400, 79, 163, 'B', 1, 5.00, 5.00),
(401, 79, 164, 'C', 0, 0.00, 5.00),
(402, 80, 165, 'B', 1, 5.00, 5.00),
(403, 80, 166, 'B', 1, 5.00, 5.00),
(404, 80, 167, 'A', 1, 5.00, 5.00),
(405, 80, 168, 'C', 0, 0.00, 5.00),
(406, 80, 169, 'C', 0, 0.00, 5.00),
(407, 81, 150, 'C', 1, 5.00, 5.00),
(408, 81, 151, 'C', 1, 5.00, 5.00),
(409, 81, 152, 'A', 1, 5.00, 5.00),
(410, 81, 153, 'B', 1, 5.00, 5.00),
(411, 81, 154, 'C', 1, 5.00, 5.00),
(412, 82, 150, 'C', 1, 5.00, 5.00),
(413, 82, 151, 'C', 1, 5.00, 5.00),
(414, 82, 152, 'A', 1, 5.00, 5.00),
(415, 82, 153, 'B', 1, 5.00, 5.00),
(416, 82, 154, 'D', 0, -0.25, 5.00),
(417, 83, 150, 'C', 1, 5.00, 5.00),
(418, 83, 151, 'C', 1, 5.00, 5.00),
(419, 83, 152, 'A', 1, 5.00, 5.00),
(420, 83, 153, 'B', 1, 5.00, 5.00),
(421, 83, 154, 'D', 0, -0.25, 5.00),
(422, 84, 150, 'C', 1, 5.00, 5.00),
(423, 84, 151, 'C', 1, 5.00, 5.00),
(424, 84, 152, 'A', 1, 5.00, 5.00),
(425, 84, 153, 'C', 0, -0.25, 5.00),
(426, 84, 154, 'D', 0, -0.25, 5.00),
(427, 85, 155, 'B', 1, 5.00, 5.00),
(428, 85, 156, 'C', 1, 5.00, 5.00),
(429, 85, 157, 'C', 1, 5.00, 5.00),
(430, 85, 158, 'B', 1, 5.00, 5.00),
(431, 85, 159, 'C', 1, 5.00, 5.00),
(432, 86, 155, 'B', 1, 5.00, 5.00),
(433, 86, 156, 'C', 1, 5.00, 5.00),
(434, 86, 157, 'C', 1, 5.00, 5.00),
(435, 86, 158, 'B', 1, 5.00, 5.00),
(436, 86, 159, 'D', 0, 0.00, 5.00),
(437, 87, 160, 'B', 1, 5.00, 5.00),
(438, 87, 161, 'B', 1, 5.00, 5.00),
(439, 87, 162, 'C', 1, 5.00, 5.00),
(440, 87, 163, 'B', 1, 5.00, 5.00),
(441, 87, 164, 'B', 1, 5.00, 5.00),
(442, 88, 160, 'B', 1, 5.00, 5.00),
(443, 88, 161, 'B', 1, 5.00, 5.00),
(444, 88, 162, 'C', 1, 5.00, 5.00),
(445, 88, 163, 'B', 1, 5.00, 5.00),
(446, 88, 164, 'C', 0, 0.00, 5.00),
(447, 89, 165, 'B', 1, 5.00, 5.00),
(448, 89, 166, 'B', 1, 5.00, 5.00),
(449, 89, 167, 'A', 1, 5.00, 5.00),
(450, 89, 168, 'B', 1, 5.00, 5.00),
(451, 89, 169, 'C', 0, 0.00, 5.00),
(452, 90, 155, 'B', 1, 5.00, 5.00),
(453, 90, 156, 'C', 1, 5.00, 5.00),
(454, 90, 157, 'C', 1, 5.00, 5.00),
(455, 90, 158, 'B', 1, 5.00, 5.00),
(456, 90, 159, 'D', 0, 0.00, 5.00),
(457, 91, 165, 'B', 1, 5.00, 5.00),
(458, 91, 166, 'B', 1, 5.00, 5.00),
(459, 91, 167, 'A', 1, 5.00, 5.00),
(460, 91, 168, 'B', 1, 5.00, 5.00),
(461, 91, 169, 'C', 0, 0.00, 5.00);

-- --------------------------------------------------------

--
-- Table structure for table `audit_chain_head`
--

CREATE TABLE `audit_chain_head` (
  `id` tinyint(4) NOT NULL,
  `last_hash` char(64) NOT NULL,
  `last_id` bigint(20) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_chain_head`
--

INSERT INTO `audit_chain_head` (`id`, `last_hash`, `last_id`) VALUES
(1, 'b5b4e12200f6cf71e4c137969d9ca7c8c86daa074a00032d98f9b4a2cb76aacc', 8);

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `college_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `entity_type` varchar(50) DEFAULT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `gmail_id` varchar(255) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `college_id`, `action`, `entity_type`, `entity_id`, `gmail_id`, `details`, `ip_address`, `created_at`) VALUES
(1, 1, NULL, 'FIRST_ADMIN_CREATED', 'user', 1, NULL, NULL, '', '2026-09-12 15:16:42'),
(2, 1, NULL, 'COLLEGE_CREATED', 'college', NULL, NULL, 'gpp', '::1', '2026-09-12 15:22:06'),
(3, 1, NULL, 'COLLEGE_UPDATED', 'college', 1, NULL, 'gpp', '::1', '2026-09-12 15:22:11'),
(4, 1, NULL, 'FACULTY_APPROVED', 'user', 2, NULL, 'Approved pending faculty registration for naitikgohel2009@gmail.com', '::1', '2026-09-12 15:32:29'),
(5, 2, NULL, 'LOGIN_FAIL_OTP', NULL, NULL, NULL, 'Incorrect OTP entered. 4 attempts remaining.', '::1', '2026-09-12 15:33:18'),
(6, 2, NULL, 'LOGIN_FAIL_OTP', NULL, NULL, NULL, 'Incorrect OTP entered. 3 attempts remaining.', '::1', '2026-09-12 15:33:32'),
(7, 2, 1, 'USER_APPROVED_TEACHER', 'user', 3, NULL, 'Approved student registration for joshiharsh1974@gmail.com', '::1', '2026-09-12 15:35:15'),
(8, 1, NULL, 'QUIZ_DELETED', 'quiz', 1, NULL, NULL, '::1', '2026-09-12 15:51:33'),
(9, 3, NULL, 'LOGIN_FAIL_OTP', NULL, NULL, NULL, 'Incorrect OTP entered. 4 attempts remaining.', '::1', '2026-09-12 15:59:47'),
(10, 3, 1, 'QUIZ_STARTED', 'quiz', 2, NULL, NULL, '::1', '2026-09-12 16:01:22'),
(11, 3, 1, 'QUIZ_SUBMITTED', 'quiz', 2, NULL, 'Result #1 FAIL', '::1', '2026-09-12 16:01:41'),
(12, 2, 1, 'QUIZ_CREATED_TEACHER', 'quiz', 3, NULL, 'Created quiz java', '::1', '2026-09-12 16:05:03'),
(13, 3, 1, 'PAYMENT_SUBMITTED', 'payment_requests', 1, NULL, 'Submitted payment of ₹99 for Master Vault (Ref: QC202609121608084B085)', '::1', '2026-09-12 16:08:10'),
(14, 1, NULL, 'PAYMENT_APPROVED', 'payment_requests', 1, NULL, 'Approved payment #1 (₹99 for Master Vault) for user #3', '::1', '2026-09-12 16:08:29'),
(15, 2, 1, 'DEVICE_RESET_TEACHER', 'user', 3, NULL, 'Teacher reset device lock for joshiharsh1974@gmail.com', '::1', '2026-09-13 10:20:54'),
(16, 3, 1, 'QUIZ_STARTED', 'quiz', 3, NULL, NULL, '::1', '2026-09-13 10:44:36'),
(17, 3, 1, 'QUIZ_SUBMITTED', 'quiz', 3, NULL, 'Result #2 FAIL', '::1', '2026-09-13 11:06:09'),
(18, 3, 1, 'QUIZ_STARTED', 'quiz', 4, NULL, NULL, '::1', '2026-09-13 11:12:38'),
(19, 3, 1, 'QUIZ_SUBMITTED', 'quiz', 4, NULL, 'Result #3 FAIL', '::1', '2026-09-13 11:16:03'),
(20, 3, 1, 'QUIZ_STARTED', 'quiz', 5, NULL, NULL, '::1', '2026-09-13 11:29:27'),
(21, 3, 1, 'QUIZ_SUBMITTED', 'quiz', 5, NULL, 'Result #4 FAIL', '::1', '2026-09-13 11:31:00'),
(22, 2, 1, 'LEARNING_ALERT_REVIEW', NULL, NULL, NULL, NULL, '::1', '2026-09-13 11:34:53'),
(23, 2, 1, 'LEARNING_ALERT_REVIEW', NULL, NULL, NULL, NULL, '::1', '2026-09-13 11:35:03'),
(24, 2, 1, 'LEARNING_ALERT_REVIEW', NULL, NULL, NULL, NULL, '::1', '2026-09-13 11:35:11'),
(25, 2, 1, 'LEARNING_TASK_UPDATE', NULL, NULL, NULL, NULL, '::1', '2026-09-13 11:35:37'),
(26, 2, 1, 'LEARNING_TASK_SAVE', NULL, NULL, NULL, NULL, '::1', '2026-09-13 11:36:07'),
(27, 3, 1, 'LEARNING_TASK_UPDATE', NULL, NULL, NULL, NULL, '::1', '2026-09-13 11:36:59'),
(28, 2, 1, 'LEARNING_LIVE_QUIZ_RELEASE', NULL, NULL, NULL, NULL, '::1', '2026-09-13 11:46:26'),
(29, 2, 1, 'LEARNING_LIVE_QUIZ_RELEASE', NULL, NULL, NULL, NULL, '::1', '2026-09-13 11:48:13'),
(30, 1, NULL, 'LEARNING_RELEASE_QUIZ', NULL, NULL, NULL, NULL, '::1', '2026-09-13 14:30:13'),
(31, 3, 1, 'QUIZ_STARTED', 'quiz', 6, NULL, NULL, '::1', '2026-09-13 15:07:19'),
(32, 3, 1, 'QUIZ_SUBMITTED', 'quiz', 6, NULL, 'Result #5 PASS', '::1', '2026-09-13 15:08:29'),
(33, 1, NULL, 'FACULTY_APPROVED', 'user', 4, NULL, 'Approved pending faculty registration for harsh.joshi1911@gmail.com', '::1', '2026-10-08 22:15:05'),
(34, 1, NULL, 'USER_DELETED', 'user', 4, NULL, 'Admin deleted user harsh and all their data.', '::1', '2026-10-08 22:18:42'),
(35, 1, NULL, 'FACULTY_APPROVED', 'user', 5, NULL, 'Approved pending faculty registration for harsh.joshi1911@gmail.com', '::1', '2026-10-08 22:20:00'),
(36, 2, 1, 'TEACHER_ACCOUNT_HANDOVER', 'users', 2, NULL, 'Teacher Naitik Gohel permanently left QuizCraft. Transferred 4 quizzes, 0 announcements, and 0 cosmetics to Harsh (#5). Reason: ', '::1', '2026-10-08 22:23:12'),
(37, 5, 1, 'LOGOUT', NULL, NULL, NULL, NULL, '::1', '2026-10-08 22:52:57'),
(38, 1, NULL, 'TEACHER_RIGHTS_ROLLBACK', 'users', 2, NULL, 'Admin Naitik rolled back handover #1. Teacher Naitik Gohel account reactivated; returned 4 quizzes, 0 announcements, and 0 cosmetics from Harsh. Reason: Faculty account restored and rights rolled back by Administrator', '::1', '2026-10-09 10:54:25'),
(39, 1, NULL, 'DEVICE_RESET_ADMIN', 'user', 3, NULL, 'Admin reset device lock for joshiharsh1974@gmail.com', '::1', '2026-10-09 10:57:53'),
(40, 1, NULL, 'USER_APPROVED', 'user', 6, NULL, 'Approved from pending: bibekchavda@gmail.com', '::1', '2026-10-09 11:31:39'),
(41, 1, NULL, 'USER_DELETED', 'user', 6, NULL, 'Admin deleted user Bibek and all their data.', '::1', '2026-10-09 11:43:44'),
(42, 1, NULL, 'USER_APPROVED', 'user', 7, NULL, 'Approved from pending: bibekchavda@gmail.com', '::1', '2026-10-09 11:44:45'),
(43, 9, NULL, 'QUIZ_STARTED', 'quiz', 8, NULL, NULL, '', '2026-10-11 16:51:13'),
(44, 10, NULL, 'QUIZ_STARTED', 'quiz', 8, NULL, NULL, '', '2026-10-11 16:51:14'),
(45, 9, NULL, 'QUIZ_SUBMITTED', 'quiz', 8, NULL, 'Result #6 FAIL', '', '2026-10-11 16:51:16'),
(46, 10, NULL, 'QUIZ_STARTED', 'quiz', 9, NULL, NULL, '', '2026-10-11 16:51:17'),
(47, 2, 1, 'DEVICE_RESET_TEACHER', 'user', 7, NULL, 'Teacher reset device lock for bibekchavda@gmail.com', '::1', '2026-10-11 16:58:52'),
(48, 7, 1, 'QUIZ_STARTED', 'quiz', 9, NULL, NULL, '::1', '2026-10-11 16:59:42'),
(49, 7, 1, 'QUIZ_STARTED', 'quiz', 7, NULL, NULL, '::1', '2026-10-11 17:00:36'),
(50, 7, 1, 'EXAM_SEC_PRINT_SCREEN', 'quiz_attempt', 10, NULL, 'Exam security event: print_screen (PrintScreen key pressed) - Attempt #10', '::1', '2026-10-11 17:01:21'),
(51, 7, 1, 'EXAM_SEC_WINDOW_BLUR', 'quiz_attempt', 10, NULL, 'Exam security event: window_blur (Window focus lost to another application) - Attempt #10', '::1', '2026-10-11 17:01:35'),
(52, 7, 1, 'EXAM_SEC_PRINT_SCREEN', 'quiz_attempt', 10, NULL, 'Exam security event: print_screen (PrintScreen key pressed) - Attempt #10', '::1', '2026-10-11 17:01:42'),
(53, 7, 1, 'EXAM_SEC_WINDOW_BLUR', 'quiz_attempt', 10, NULL, 'Exam security event: window_blur (Window focus lost to another application) - Attempt #10', '::1', '2026-10-11 17:01:46'),
(54, 7, 1, 'EXAM_SEC_WINDOW_BLUR', 'quiz_attempt', 10, NULL, 'Exam security event: window_blur (Window focus lost to another application) - Attempt #10', '::1', '2026-10-11 17:01:49'),
(55, 7, 1, 'EXAM_SEC_WINDOW_BLUR', 'quiz_attempt', 10, NULL, 'Exam security event: window_blur (Window focus lost to another application) - Attempt #10', '::1', '2026-10-11 17:01:54'),
(56, 7, 1, 'EXAM_SEC_TAB_HIDDEN', 'quiz_attempt', 10, NULL, 'Exam security event: tab_hidden (Student switched tab or minimized browser window) - Attempt #10', '::1', '2026-10-11 17:01:56'),
(57, 7, 1, 'EXAM_SEC_WINDOW_BLUR', 'quiz_attempt', 10, NULL, 'Exam security event: window_blur (Window focus lost to another application) - Attempt #10', '::1', '2026-10-11 17:02:02'),
(58, 2, 1, 'LOGOUT', NULL, NULL, NULL, NULL, '::1', '2026-10-29 18:33:40'),
(59, 2, 1, 'DEVICE_RESET_TEACHER', 'user', 7, NULL, 'Teacher reset device lock for bibekchavda@gmail.com', '::1', '2026-10-29 18:34:46'),
(60, 7, 1, 'QUIZ_SUBMITTED', 'quiz', 9, NULL, 'Result #7 FAIL', '::1', '2026-10-29 18:35:51'),
(61, 7, 1, 'QUIZ_STARTED', 'quiz', 9, NULL, NULL, '::1', '2026-10-29 18:35:57'),
(62, 7, 1, 'QUIZ_SUBMITTED', 'quiz', 7, NULL, 'Result #8 FAIL', '::1', '2026-10-29 18:36:23'),
(63, 7, 1, 'QUIZ_STARTED', 'quiz', 7, NULL, NULL, '::1', '2026-10-29 18:36:27'),
(64, 7, 1, 'EXAM_SEC_PRINT_SCREEN', 'quiz_attempt', 12, NULL, 'Exam security event: print_screen (PrintScreen key pressed) - Attempt #12', '::1', '2026-10-29 18:36:39'),
(65, 7, 1, 'EXAM_SEC_WINDOW_BLUR', 'quiz_attempt', 12, NULL, 'Exam security event: window_blur (Window focus lost to another application) - Attempt #12', '::1', '2026-10-29 18:36:43'),
(66, 7, 1, 'EXAM_SEC_PRINT_SCREEN', 'quiz_attempt', 12, NULL, 'Exam security event: print_screen (PrintScreen key pressed) - Attempt #12', '::1', '2026-10-29 18:37:26'),
(67, 7, 1, 'EXAM_SEC_WINDOW_BLUR', 'quiz_attempt', 12, NULL, 'Exam security event: window_blur (Window focus lost to another application) - Attempt #12', '::1', '2026-10-29 18:37:35'),
(68, 7, 1, 'EXAM_SEC_PRINT_SCREEN', 'quiz_attempt', 12, NULL, 'Exam security event: print_screen (PrintScreen key pressed) - Attempt #12', '::1', '2026-10-29 18:37:41'),
(69, 7, 1, 'EXAM_SEC_WINDOW_BLUR', 'quiz_attempt', 12, NULL, 'Exam security event: window_blur (Window focus lost to another application) - Attempt #12', '::1', '2026-10-29 18:37:44'),
(70, 7, 1, 'QUIZ_SUBMITTED', 'quiz', 7, NULL, 'Result #9 PASS', '::1', '2026-10-29 18:40:02'),
(71, 7, NULL, 'LOGOUT', NULL, NULL, NULL, NULL, '::1', '2026-10-29 18:41:47'),
(72, 7, 1, 'QUIZ_STARTED', 'quiz', 7, NULL, NULL, '::1', '2026-10-29 19:51:01'),
(73, 1, NULL, 'LOGOUT', NULL, NULL, NULL, NULL, '::1', '2026-10-29 19:58:47'),
(74, 1, NULL, 'LOGOUT', NULL, NULL, NULL, NULL, '::1', '2026-10-30 11:25:08'),
(75, 2, 1, 'COLLEGE_STATUS_TOGGLED', 'college', 1, NULL, NULL, '::1', '2026-10-30 12:55:39'),
(76, 2, 1, 'COLLEGE_UPDATED', 'college', 1, NULL, 'gpp', '::1', '2026-10-30 12:55:45'),
(77, 7, NULL, 'LOGOUT', NULL, NULL, NULL, NULL, '::1', '2026-10-30 13:26:03'),
(78, 5, 1, 'USER_APPROVED_TEACHER', 'user', 11, NULL, 'Approved student registration for abab200903@gmail.com', '::1', '2026-10-30 13:27:13'),
(79, 11, NULL, 'LOGOUT', NULL, NULL, NULL, NULL, '::1', '2026-10-30 13:32:45'),
(80, 11, 1, 'QUIZ_STARTED', 'quiz', 6, NULL, NULL, '::1', '2026-10-30 13:39:54'),
(81, 11, 1, 'QUIZ_STARTED', 'quiz', 9, NULL, NULL, '::1', '2026-10-30 13:40:11'),
(82, 11, 1, 'QUIZ_SUBMITTED', 'quiz', 9, NULL, 'Result #10 FAIL', '::1', '2026-10-30 13:41:04'),
(83, 5, 1, 'USER_UPDATED_TEACHER', 'user', 11, NULL, NULL, '::1', '2026-10-30 13:44:06'),
(84, 11, 1, 'QUIZ_STARTED', 'quiz', 10, NULL, NULL, '::1', '2026-10-30 13:46:03'),
(85, 11, 1, 'QUIZ_SUBMITTED', 'quiz', 10, NULL, 'Result #11 FAIL', '::1', '2026-10-30 13:46:49'),
(86, 11, NULL, 'LOGOUT', NULL, NULL, NULL, NULL, '::1', '2026-10-30 14:23:28'),
(87, 11, NULL, 'LOGIN_FAIL_OTP', NULL, NULL, NULL, 'Incorrect OTP entered. 4 attempts remaining.', '::1', '2026-10-30 15:02:27'),
(88, 11, NULL, 'LOGIN_FAIL_OTP', NULL, NULL, NULL, 'Incorrect OTP entered. 3 attempts remaining.', '::1', '2026-10-30 15:02:38'),
(89, 2, 1, 'PAYMENT_SUBMITTED', 'payment_requests', 2, NULL, 'Submitted payment of ₹99 for Master Vault (Ref: QC20261030150737E96B2)', '::1', '2026-10-30 15:07:38'),
(90, 2, 1, 'PAYMENT_APPROVED', 'payment_requests', 2, NULL, 'Approved payment #2 (₹99 for Master Vault) for user #2', '::1', '2026-10-30 15:08:01'),
(91, 11, 1, 'PAYMENT_SUBMITTED', 'payment_requests', 3, NULL, 'Submitted payment of ₹25 for Emerald Code Exterminator (Ref: QC202610301510455632E)', '::1', '2026-10-30 15:10:48'),
(92, 2, 1, 'PAYMENT_APPROVED', 'payment_requests', 3, NULL, 'Approved payment #3 (₹25 for Emerald Code Exterminator) for user #11', '::1', '2026-10-30 15:11:14'),
(93, 11, 1, 'PAYMENT_SUBMITTED', 'payment_requests', 4, NULL, 'Submitted payment of ₹99 for Master Vault (Ref: QC20261030152100D9435)', '::1', '2026-10-30 15:21:04'),
(94, 2, 1, 'PAYMENT_APPROVED', 'payment_requests', 4, NULL, 'Approved payment #4 (₹99 for Master Vault) for user #11', '::1', '2026-10-30 15:21:15'),
(95, 11, 1, 'QUIZ_STARTED', 'quiz', 11, NULL, NULL, '::1', '2026-10-30 15:24:35'),
(96, 11, 1, 'QUIZ_SUBMITTED', 'quiz', 11, NULL, 'Result #12 FAIL', '::1', '2026-10-30 15:25:20'),
(97, 11, NULL, 'LOGOUT', NULL, NULL, NULL, NULL, '::1', '2026-10-30 15:27:35'),
(98, 5, 1, 'ANNOUNCEMENT_CREATED', 'announcement', 1, NULL, NULL, '::1', '2026-10-30 15:37:44'),
(99, 11, NULL, 'LOGIN_FAIL_OTP', NULL, NULL, NULL, 'Incorrect OTP entered. 4 attempts remaining.', '::1', '2026-10-30 15:38:21'),
(100, 2, 1, 'COLLEGE_STATUS_TOGGLED', 'college', 1, NULL, NULL, '::1', '2026-10-30 15:44:21'),
(101, 2, 1, 'USER_UPDATED_ADMIN', 'user', 5, NULL, 'Admin updated details for user.', '::1', '2026-10-30 15:45:32'),
(102, 2, 1, 'USER_UPDATED_ADMIN', 'user', 5, NULL, 'Admin updated details for user.', '::1', '2026-10-30 15:46:18'),
(103, 2, 1, 'USER_UPDATED_ADMIN', 'user', 11, NULL, 'Admin updated details for user.', '::1', '2026-10-30 15:46:52'),
(104, 11, NULL, 'LOGOUT', NULL, NULL, NULL, NULL, '::1', '2026-10-30 15:48:17'),
(105, 5, 1, 'LOGOUT', NULL, NULL, NULL, NULL, '::1', '2026-10-30 15:52:32'),
(106, 11, NULL, 'LOGOUT', NULL, NULL, NULL, NULL, '::1', '2026-10-30 15:55:04'),
(107, 2, 1, 'COLLEGE_UPDATED', 'college', 1, NULL, 'gpp', '::1', '2026-10-30 15:58:03'),
(108, 5, 1, 'LOGOUT', NULL, NULL, NULL, NULL, '::1', '2026-10-30 16:04:39'),
(109, 3, 1, 'USER_APPROVED_TEACHER', 'user', 12, NULL, 'Approved student registration for abab200903@gmail.com', '::1', '2026-10-30 16:04:51'),
(110, 2, 1, 'LOGOUT', NULL, NULL, NULL, NULL, '::1', '2026-10-30 16:09:02'),
(111, 5, 1, 'LEARNING_STEPUP', NULL, NULL, NULL, NULL, '::1', '2026-11-04 21:50:09'),
(112, 5, 1, 'LEARNING_PRIVACY_REQUEST', NULL, NULL, NULL, NULL, '::1', '2026-11-04 21:50:26'),
(113, 5, 1, 'LEARNING_DOUBT_ADD', NULL, NULL, NULL, NULL, '::1', '2026-11-04 21:54:51'),
(114, 2, 1, 'LEARNING_DOUBT_REPLY', NULL, NULL, NULL, NULL, '::1', '2026-11-04 21:55:58'),
(115, 5, 1, 'LEARNING_DOUBT_RESOLVE', NULL, NULL, NULL, NULL, '::1', '2026-11-04 21:56:08'),
(116, 5, 1, 'QUIZ_STARTED', 'quiz', 11, NULL, NULL, '::1', '2026-11-04 22:09:34'),
(117, 12, NULL, 'LOGOUT', NULL, NULL, NULL, NULL, '::1', '2026-11-04 23:49:35'),
(118, 1, NULL, 'DEVICE_RESET_ADMIN', 'user', 3, NULL, 'Admin reset device lock for joshiharsh1974@gmail.com', '::1', '2026-11-04 23:51:08'),
(119, 1, NULL, 'DEVICE_RESET_ADMIN', 'user', 3, NULL, 'Admin reset device lock for joshiharsh1974@gmail.com', '::1', '2026-11-04 23:51:41'),
(120, 1, NULL, 'DEVICE_RESET_ADMIN', 'user', 5, NULL, 'Admin reset device lock for harsh.joshi1911@gmail.com', '::1', '2026-11-04 23:51:45'),
(121, 5, 1, 'QUIZ_SUBMITTED', 'quiz', 11, NULL, 'Result #13 FAIL', '::1', '2026-11-04 23:52:15'),
(122, 5, 1, 'QUIZ_STARTED', 'quiz', 11, NULL, NULL, '::1', '2026-11-04 23:52:21'),
(123, 1, NULL, 'FACULTY_APPROVED', 'user', 13, NULL, 'Approved pending faculty registration for aryanbharkhada06@gmail.com', '::1', '2026-12-10 15:31:07'),
(124, 13, 1, 'LEARNING_RESOURCE_ADD', NULL, NULL, NULL, NULL, '::1', '2026-12-10 15:39:37'),
(125, 13, 1, 'LEARNING_RESOURCE_HIDE', NULL, NULL, NULL, NULL, '::1', '2026-12-10 15:39:51'),
(126, 13, 1, 'LEARNING_RESOURCE_ADD', NULL, NULL, NULL, NULL, '::1', '2026-12-10 15:40:50'),
(127, 13, 1, 'LEARNING_RESOURCE_ADD', NULL, NULL, NULL, NULL, '::1', '2026-12-10 15:43:34'),
(128, 7, 1, 'LEARNING_DOUBT_ADD', NULL, NULL, NULL, NULL, '::1', '2026-12-10 15:47:40'),
(129, 13, 1, 'LEARNING_LIVE_QUIZ_RELEASE', NULL, NULL, NULL, NULL, '::1', '2026-12-10 16:04:18'),
(130, 1, NULL, 'FACULTY_APPROVED', 'user', 15, NULL, 'Approved pending faculty registration for aryanbharkhada06@gmail.com (Semester: Sem 1)', '::1', '2026-12-10 19:17:58'),
(131, 15, 1, 'DEVICE_RESET_TEACHER', 'user', 7, NULL, 'Teacher reset device lock for bibekchavda@gmail.com', '::1', '2026-12-10 19:21:13'),
(132, 15, 1, 'LOGOUT', NULL, NULL, NULL, NULL, '::1', '2026-12-11 18:25:30'),
(133, 1, NULL, 'COLLEGE_STATUS_TOGGLED', 'college', 1, NULL, NULL, '::1', '2026-12-11 18:27:22'),
(134, 1, NULL, 'COLLEGE_UPDATED', 'college', 1, NULL, 'gpp', '::1', '2026-12-11 18:27:28'),
(135, 1, NULL, 'TEACHER_SEMESTER_SWAP', 'user', 3, NULL, 'For Better Future Grow', '::1', '2026-12-11 18:40:33'),
(136, 1, NULL, 'LEARNING_RESOURCE_HIDE', NULL, NULL, NULL, NULL, '::1', '2026-12-11 18:43:51'),
(137, 1, NULL, 'QUIZ_DUPLICATED', 'quiz', 19, NULL, 'Duplicated from quiz #11', '::1', '2026-12-11 18:45:42'),
(138, 1, NULL, 'PAYMENT_SUBMITTED', 'payment_requests', 5, NULL, 'Submitted payment of ₹1 for 1-Day Unlimited AI Pass (Ref: QC2026121118495637755)', '::1', '2026-12-11 18:49:59'),
(139, 1, NULL, 'PAYMENT_APPROVED', 'payment_requests', 5, NULL, 'Approved payment #5 (₹1 for 1-Day Unlimited AI Pass) for user #1', '::1', '2026-12-11 18:50:15'),
(140, 1, NULL, 'LEARNING_RESOURCE_ADD', NULL, NULL, NULL, NULL, '::1', '2026-12-11 18:53:40'),
(141, 1, NULL, 'ACADEMIC_TEST_DATE_SET', 'academic_session', 0, NULL, 'Set simulated academic test date to 2027-02-01', '::1', '2026-12-12 10:47:40'),
(142, 1, NULL, 'SESSION_CREATED', 'academic_session', 2, NULL, 'Created academic session Academic Year 2027-28 (2027-28)', '::1', '2026-12-12 10:49:33'),
(143, 1, NULL, 'ACADEMIC_TEST_DATE_SET', 'academic_session', 0, NULL, 'Set simulated academic test date to 2027-07-02', '::1', '2026-12-12 10:49:56'),
(144, 1, NULL, 'ACADEMIC_TEST_DATE_RESET', 'academic_session', 0, NULL, 'Reset simulated test date', '::1', '2026-12-12 10:59:53'),
(145, 1, NULL, 'PROMOTION_RULES_UPDATED', 'promotion_rules', 1, NULL, 'Updated semester promotion and detention rules', '::1', '2026-12-12 11:32:44'),
(146, 1, NULL, 'DEVICE_RESET_ADMIN', 'user', 5, NULL, 'Admin reset device lock for harsh.joshi1911@gmail.com', '::1', '2026-12-12 11:34:50'),
(147, 5, NULL, 'LOGIN_FAIL_OTP', NULL, NULL, NULL, 'Incorrect OTP entered. 4 attempts remaining.', '::1', '2026-12-12 11:35:21'),
(148, 5, 1, 'QUIZ_SUBMITTED', 'quiz', 11, NULL, 'Result #26 FAIL', '::1', '2026-12-12 11:35:37'),
(149, 5, 1, 'QUIZ_STARTED', 'quiz', 11, NULL, NULL, '::1', '2026-12-12 11:35:49'),
(150, 5, 1, 'QUIZ_SUBMITTED', 'quiz', 11, NULL, 'Result #27 FAIL', '::1', '2026-12-12 11:35:59'),
(151, 5, 1, 'QUIZ_STARTED', 'quiz', 11, NULL, NULL, '::1', '2026-12-12 11:36:06'),
(152, 5, 1, 'QUIZ_SUBMITTED', 'quiz', 11, NULL, 'Result #28 FAIL', '::1', '2026-12-12 11:36:38'),
(153, 5, 1, 'QUIZ_STARTED', 'quiz', 11, NULL, NULL, '::1', '2026-12-12 11:41:14'),
(154, 5, 1, 'QUIZ_SUBMITTED', 'quiz', 11, NULL, 'Result #29 FAIL', '::1', '2026-12-12 11:41:29'),
(155, 5, 1, 'QUIZ_STARTED', 'quiz', 11, NULL, NULL, '::1', '2026-12-12 11:41:38'),
(156, 5, 1, 'QUIZ_SUBMITTED', 'quiz', 11, NULL, 'Result #30 FAIL', '::1', '2026-12-12 11:41:49'),
(157, 5, 1, 'QUIZ_STARTED', 'quiz', 11, NULL, NULL, '::1', '2026-12-12 11:42:51'),
(158, 5, 1, 'QUIZ_SUBMITTED', 'quiz', 11, NULL, 'Result #31 FAIL', '::1', '2026-12-12 11:42:58'),
(159, 5, 1, 'QUIZ_STARTED', 'quiz', 11, NULL, NULL, '::1', '2026-12-12 11:43:13'),
(160, 5, 1, 'QUIZ_SUBMITTED', 'quiz', 11, NULL, 'Result #32 FAIL', '::1', '2026-12-12 11:43:29'),
(161, 1, NULL, 'USER_UPDATED_ADMIN', 'user', 5, NULL, 'Admin updated details for user (Semester/Class: Sem 1).', '::1', '2026-12-12 11:49:52'),
(162, 1, NULL, 'USER_UPDATED_ADMIN', 'user', 15, NULL, 'Admin updated details for user (Semester/Class: All).', '::1', '2026-12-12 11:50:57'),
(163, 15, 1, 'USER_UPDATED_TEACHER', 'user', 5, NULL, 'Updated student profile/enrollment/class', '::1', '2026-12-12 11:51:56'),
(164, 5, 1, 'QUIZ_STARTED', 'quiz', 20, NULL, NULL, '::1', '2026-12-12 11:52:10'),
(165, 5, 1, 'QUIZ_SUBMITTED', 'quiz', 20, NULL, 'Result #33 FAIL', '::1', '2026-12-12 11:53:06'),
(166, 5, 1, 'QUIZ_STARTED', 'quiz', 20, NULL, NULL, '::1', '2026-12-12 11:56:00'),
(167, 5, 1, 'QUIZ_SUBMITTED', 'quiz', 20, NULL, 'Result #34 FAIL', '::1', '2026-12-12 11:58:26'),
(168, 5, 1, 'QUIZ_STARTED', 'quiz', 18, NULL, NULL, '::1', '2026-12-12 12:01:13'),
(169, 5, 1, 'QUIZ_SUBMITTED', 'quiz', 18, NULL, 'Result #35 PASS', '::1', '2026-12-12 12:01:54'),
(170, 3, 1, 'DEVICE_RESET_TEACHER', 'user', 7, NULL, 'Teacher reset device lock for bibekchavda@gmail.com', '::1', '2026-12-14 18:17:16'),
(171, 1, NULL, 'ACADEMIC_TEST_DATE_SET', 'academic_session', 0, NULL, 'Test date 2027-02-11; promoted=0', '::1', '2026-12-25 14:14:42'),
(172, 1, NULL, 'STUDENT_UPDATED_CALENDAR', 'user', 39, NULL, 'Updated student Ananya Chauhan (Sem 6 / graduation_completed)', '::1', '2026-12-25 14:15:56'),
(173, 3, 1, 'DEVICE_RESET_TEACHER', 'user', 7, NULL, 'Teacher reset device lock for bibekchavda@gmail.com', '::1', '2026-12-25 14:26:35'),
(174, 3, 1, 'USER_UPDATED_TEACHER', 'user', 7, NULL, 'Updated student college/dept/class/profile/status', '::1', '2026-12-25 14:35:30'),
(175, 3, 1, 'USER_UPDATED_TEACHER', 'user', 41, NULL, 'Updated student college/dept/class/profile/status', '::1', '2026-12-25 14:36:42'),
(176, 1, NULL, 'ACADEMIC_TEST_DATE_RESET', 'academic_session', 0, NULL, 'Reset simulated test date', '::1', '2026-12-25 14:37:31'),
(177, 3, 1, 'USER_UPDATED_TEACHER', 'user', 42, NULL, 'Updated student college/dept/class/profile/status', '::1', '2026-12-25 14:38:11'),
(178, 1, NULL, 'PROGRESSION_REVERSED', 'semester_progression_history', 20, NULL, 'Reversed progression #20 for Ananya Chauhan: Restored from Pass-Out / Alumni list by Admin', '::1', '2026-12-26 11:11:18'),
(179, 1, NULL, 'ACADEMIC_TEST_DATE_SET', 'academic_session', 0, NULL, 'Test date 2027-02-10; promoted=0', '::1', '2026-12-26 11:11:49'),
(180, 1, NULL, 'ACADEMIC_TEST_DATE_RESET', 'academic_session', 0, NULL, 'Reset simulated test date', '::1', '2026-12-26 11:12:10'),
(181, 1, NULL, 'AUTO_PROMOTION_RULES_UPDATED', 'promotion_rules', 1, NULL, 'Auto=1, MinPct=0, Grad=1, PromotedNow=0', '::1', '2026-12-26 11:12:16'),
(182, 1, NULL, 'ACADEMIC_TEST_DATE_SET', 'academic_session', 0, NULL, 'Test date 2027-02-24; promoted=3', '::1', '2026-12-26 11:12:28'),
(183, 1, NULL, 'NEW_ACADEMIC_CALENDAR_STARTED', 'academic_session', 3, NULL, 'Started Academic 2027-28 (2027-28); reused Semesters 1-6', '::1', '2026-12-26 11:13:21'),
(184, 1, NULL, 'STUDENT_GRADUATED', 'user', 39, NULL, 'New Academic Year 2027-28 (Sem 6 completed)', '::1', '2026-12-26 11:13:22'),
(185, 1, NULL, 'STUDENT_SEMESTER_TRANSFER', 'user', 36, NULL, 'Transferred student Rohan Solanki to Semester 6 (New Academic Year 2027-28 (Sem 5 -> Sem 6))', '::1', '2026-12-26 11:13:22'),
(186, 1, NULL, 'STUDENT_SEMESTER_TRANSFER', 'user', 37, NULL, 'Transferred student Meera Gohil to Semester 6 (New Academic Year 2027-28 (Sem 5 -> Sem 6))', '::1', '2026-12-26 11:13:22'),
(187, 1, NULL, 'STUDENT_SEMESTER_TRANSFER', 'user', 34, NULL, 'Transferred student Aarav Shah to Semester 4 (New Academic Year 2027-28 (Sem 3 -> Sem 4))', '::1', '2026-12-26 11:13:22'),
(188, 1, NULL, 'STUDENT_SEMESTER_TRANSFER', 'user', 35, NULL, 'Transferred student Diya Parmar to Semester 4 (New Academic Year 2027-28 (Sem 3 -> Sem 4))', '::1', '2026-12-26 11:13:22'),
(189, 1, NULL, 'STUDENT_SEMESTER_TRANSFER', 'user', 5, NULL, 'Transferred student Harsh to Semester 3 (New Academic Year 2027-28 (Sem 2 -> Sem 3))', '::1', '2026-12-26 11:13:22'),
(190, 1, NULL, 'STUDENT_SEMESTER_TRANSFER', 'user', 7, NULL, 'Transferred student Bibek to Semester 3 (New Academic Year 2027-28 (Sem 2 -> Sem 3))', '::1', '2026-12-26 11:13:22'),
(191, 1, NULL, 'STUDENT_SEMESTER_TRANSFER', 'user', 42, NULL, 'Transferred student Nisha Odedra to Semester 3 (New Academic Year 2027-28 (Sem 2 -> Sem 3))', '::1', '2026-12-26 11:13:22'),
(192, 1, NULL, 'STUDENT_SEMESTER_TRANSFER', 'user', 41, NULL, 'Transferred student Karan Vaghela to Semester 2 (New Academic Year 2027-28 (Sem 1 -> Sem 2))', '::1', '2026-12-26 11:13:22'),
(193, 1, NULL, 'ACADEMIC_TEST_DATE_SET', 'academic_session', 0, NULL, 'Test date 2027-07-29; promoted=0', '::1', '2026-12-26 11:13:59'),
(194, 1, NULL, 'ACADEMIC_TEST_DATE_SET', 'academic_session', 0, NULL, 'Test date 2028-01-01; promoted=2', '::1', '2026-12-26 11:14:26'),
(195, 1, NULL, 'GRADUATION_REPORT_EMAILED', 'user', 38, NULL, 'Emailed QuizCraft_Academic_Report_Kabir_Rathod.pdf to kabir.student@quizcraft.test — Academic report PDF emailed successfully.', '::1', '2026-12-26 11:24:22'),
(196, 1, NULL, 'USER_UPDATED_ADMIN', 'user', 3, NULL, 'Admin updated details for user (Semester/Class: Sem 1).', '::1', '2026-12-26 18:12:21'),
(197, 3, 1, 'DEVICE_RESET_TEACHER', 'user', 5, NULL, 'Teacher reset device lock for harsh.joshi1911@gmail.com', '::1', '2026-12-26 18:13:12'),
(198, 1, NULL, 'GRADUATION_REPORT_EMAILED', 'user', 39, NULL, 'Emailed QuizCraft_Academic_Report_Ananya_Chauhan.pdf to ananya.student@quizcraft.test — Academic report PDF emailed successfully.', '::1', '2026-12-26 18:20:20'),
(199, 1, NULL, 'TEACHER_ASSIGNMENT_APPROVED', 'teacher_subject_request', 4, NULL, 'Approved teacher #33 for semester #3 subject #7', '::1', '2026-12-26 18:20:39'),
(200, 3, 1, 'TEACHER_ASSIGNMENT_REQUESTED', 'user', 3, NULL, 'Requested 1 subject(s) for Semester 5', '::1', '2026-12-27 13:22:35'),
(201, 1, NULL, 'TEACHER_ASSIGNMENT_APPROVED', 'teacher_subject_request', 5, NULL, 'Approved teacher #3 for semester #5 subject #5', '::1', '2026-12-27 13:22:49'),
(202, 1, NULL, 'DEVICE_RESET_ADMIN', 'user', 5, NULL, 'Admin reset device lock for harsh.joshi1911@gmail.com', '::1', '2026-12-27 13:24:33'),
(203, 1, NULL, 'SUBJECT_UPDATED', 'subject', 4, NULL, 'Updated subject Web Development with PHP', '::1', '2026-12-27 13:34:00'),
(204, 1, NULL, 'TEACHER_ASSIGNMENT_UPDATED', 'teacher_subject_assignment', 5, NULL, 'Changed assignment to Semester 4 / Web Development with PHP', '::1', '2026-12-27 13:34:30'),
(205, 1, NULL, 'QUIZ_AUDIENCE_UPDATED', 'quiz', 19, NULL, 'Explicit owner, department and class assignment; saved as draft', '::1', '2026-12-27 13:36:01'),
(206, 5, 1, 'QUIZ_STARTED', 'quiz', 19, NULL, NULL, '::1', '2026-12-27 14:03:49'),
(207, 5, 1, 'QUIZ_SUBMITTED', 'quiz', 19, NULL, 'Result #36 PASS', '::1', '2026-12-27 14:04:44'),
(208, 5, 1, 'QUIZ_STARTED', 'quiz', 19, NULL, NULL, '::1', '2026-12-27 14:13:51'),
(209, 5, 1, 'QUIZ_SUBMITTED', 'quiz', 19, NULL, 'Result #37 PASS', '::1', '2026-12-27 14:14:55'),
(210, 1, NULL, 'GRADUATION_REPORT_EMAILED', 'user', 43, NULL, 'Emailed QuizCraft_Academic_Report_Devanshi_Mori.pdf to devanshi.student@quizcraft.test — Email with PDF attachment sent successfully.', '::1', '2026-12-27 14:23:15'),
(211, 1, NULL, 'GRADUATION_REPORT_EMAILED', 'user', 43, NULL, 'Emailed QuizCraft_Academic_Report_Devanshi_Mori.pdf to devanshi.student@quizcraft.test — Email with PDF attachment(s) sent successfully.', '::1', '2026-12-27 14:53:06'),
(212, 34, 1, 'QUIZ_STARTED', 'quiz', 19, NULL, NULL, '::1', '2026-12-27 14:55:51'),
(213, 34, 1, 'QUIZ_SUBMITTED', 'quiz', 19, NULL, 'Result #38 FAIL', '::1', '2026-12-27 14:56:13'),
(214, 34, 1, 'QUIZ_STARTED', 'quiz', 19, NULL, NULL, '::1', '2026-12-27 14:56:39'),
(215, 34, 1, 'QUIZ_SUBMITTED', 'quiz', 19, NULL, 'Result #39 FAIL', '::1', '2026-12-27 14:57:18'),
(216, 1, 1, 'SESSION_ARCHIVED', 'academic_session', 4, NULL, 'Archived Academic Session 2024-25 PDF bundle', '127.0.0.1', '2025-06-30 23:55:00'),
(217, 1, 1, 'GRADUATION_BATCH_COMPLETED', 'academic_session', 4, NULL, 'Graduated 2025 batch alumni (Parth Pandya, Krutika Barot)', '127.0.0.1', '2025-06-30 23:56:00'),
(218, 30, 1, 'TOURNAMENT_COMPLETED', 'tournament', 5, NULL, 'Monsoon Code Cup 2025 concluded — Winner #65 Nikhil Sondarva', '127.0.0.1', '2025-09-12 12:00:00'),
(219, 1, 1, 'TEACHER_HANDOVER_COMPLETED', 'teacher_handover', 1, NULL, 'Transferred 2 quizzes from #32 to #31 for sabbatical', '127.0.0.1', '2026-06-28 16:30:00'),
(220, 1, 1, 'SESSION_ARCHIVED', 'academic_session', 3, NULL, 'Archived Academic Session 2025-26 PDF bundle', '127.0.0.1', '2026-06-30 23:55:00'),
(221, 1, 1, 'GRADUATION_BATCH_COMPLETED', 'academic_session', 3, NULL, 'Graduated 2026 batch alumni (Nikhil Sondarva, Bhumi Kakkad)', '127.0.0.1', '2026-06-30 23:57:00'),
(222, 1, 1, 'PROMOTION_RULES_UPDATED', 'promotion_rules', 1, NULL, 'Set min_pass_percentage to 40.00% and enabled auto promotion', '127.0.0.1', '2026-07-01 09:05:00'),
(223, 45, 1, 'SUBJECT_ASSIGNED', 'subject', 17, NULL, 'Assigned Cloud Infrastructure & DevOps (IT501)', '127.0.0.1', '2026-07-02 13:00:00'),
(224, 46, 1, 'SUBJECT_ASSIGNED', 'subject', 20, NULL, 'Assigned Manufacturing Processes (ME501)', '127.0.0.1', '2026-07-02 13:30:00'),
(225, 1, 1, 'STUDENT_QUIZ_BLOCKED', 'user', 68, NULL, 'Temporarily blocked Sagar Chavda for repeated proctoring violations', '127.0.0.1', '2026-12-21 10:15:00'),
(226, 1, 1, 'FUTURE_SESSION_PLANNED', 'academic_session', 2, NULL, 'Created upcoming Academic Session 2027-28 draft', '127.0.0.1', '2026-12-27 10:00:00'),
(227, 30, 1, 'QUIZ_SCHEDULED', 'quiz', 34, NULL, 'Scheduled Cyber Security Final Exam (Jan 2027)', '127.0.0.1', '2026-12-26 10:00:00'),
(228, 1, NULL, 'LOGOUT', NULL, NULL, NULL, NULL, '152.58.63.247', '2026-12-27 19:57:36'),
(229, 1, NULL, 'GMAIL_SETTINGS_UPDATED', 'settings', 0, NULL, 'Updated Gmail SMTP sender to ngohel009@gmail.com', '152.58.63.247', '2026-12-27 20:14:30'),
(230, 1, NULL, 'LOGOUT', NULL, NULL, NULL, NULL, '152.58.63.247', '2026-12-27 20:15:27'),
(231, 1, NULL, 'LOGOUT', NULL, NULL, NULL, NULL, '152.58.63.247', '2026-12-27 20:26:56'),
(232, 1, NULL, 'LOGOUT', NULL, NULL, NULL, NULL, '152.59.16.13', '2026-12-27 21:07:07'),
(233, 1, NULL, 'LOGOUT', NULL, NULL, NULL, NULL, '152.59.16.117', '2026-12-27 21:07:44'),
(234, 3, 1, 'DEVICE_RESET_TEACHER', 'user', 5, NULL, 'Teacher reset device lock for harsh.joshi1911@gmail.com', '152.59.16.117', '2026-12-27 21:08:44'),
(235, 3, 1, 'LOGOUT', NULL, NULL, NULL, NULL, '152.59.16.117', '2026-12-27 21:08:52'),
(236, 5, NULL, 'LOGOUT', NULL, NULL, NULL, NULL, '152.59.16.117', '2026-12-27 21:09:39'),
(237, 1, NULL, 'LOGOUT', NULL, NULL, NULL, NULL, '152.59.17.57', '2026-12-28 10:00:46');

-- --------------------------------------------------------

--
-- Table structure for table `auth_throttle`
--

CREATE TABLE `auth_throttle` (
  `bucket_key` char(64) NOT NULL,
  `hits` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `auth_throttle`
--

INSERT INTO `auth_throttle` (`bucket_key`, `hits`, `expires_at`) VALUES
('0d04439472d2c84fdf5caa9967ffafe01a9259416d441d359e83a9c2f1793b53', 1, '2026-12-28 19:15:29'),
('0d59640ff1afad702c497fc1b337e68cb927b49f6d085a6dbcc3f7b4aaf2568c', 1, '2026-12-27 15:19:48'),
('11d0cb735192d6510c049163b6fdb366d8452efe85fca6c3c854f8884ea85c9b', 1, '2026-12-27 20:59:08'),
('14fc602972f72cb66b2b95c08151fb44c1d233655c4c55eeb2298718b9fe17d2', 1, '2026-12-27 13:58:05'),
('1611c2dbec12d04371bd61e622aa856178b7a172a50fcfb1ff39e3651ee0469c', 2, '2026-12-28 10:25:25'),
('1760ae2f5c05b82828402a45ff68297fd1a19257ce9ec8a431352915cc0d4c36', 8, '2026-12-10 16:09:18'),
('190a56eb02e28a130b77abf9c628f9e4bc622a112a911c99795a684c0dbb7107', 1, '2026-12-25 14:41:55'),
('2023cc94a4833df2f056e9ce9499ba263daa1e52f67377e94fd1c19a8a3382d3', 1, '2026-12-27 13:58:05'),
('236b752d5b9bf4a17b080928df1d50c6ef2333fdff3cbbd5c1dcd1951b7b3922', 1, '2026-11-04 22:05:09'),
('3311b30fbab7fb982fe3a6a6bf2de8c30b64efae00288d1354fa87bd47a9ae11', 2, '2026-12-27 21:32:34'),
('379409845c6851e324a896dd83db7b3d9880bf3bf9e662363417edf86a0c8bd9', 1, '2026-12-28 10:23:08'),
('3a8c510daf24f9d9c529d497e2f815dce0dd98dc5949fbda0f4fa150c59d9348', 1, '2026-12-28 10:22:14'),
('3e533050582ebc9afca11764f516ff3d2722751c5e6bf8cbb1143e73f0e3024f', 1, '2026-12-25 14:53:43'),
('43114c60f41c2110e736c188ff9e347197705b2e3789b699e8189332fae72531', 1, '2026-12-28 19:15:29'),
('45ebb30e536c7ad9927efe2a2982fdedbfad5276ef433c89c30f8f9b6c1c3391', 1, '2026-12-27 20:58:45'),
('4e388cd37a1a31d422bc63f2c90e4266117723ed9cf3f758e4e09a38bbb84ed5', 1, '2026-12-27 13:58:28'),
('55e23c5cf67ffd6fc9db444e0fbe23ca3b3204460f441c2a5fafeb3c81537acb', 1, '2026-12-28 10:14:34'),
('5901790d1d69d7b81eb1f34ed0dd81dde9811918f57e6d96f9357b1c2028da92', 4, '2026-12-27 13:57:45'),
('5ec7c0f387f67c55a230850dc903f454a560e4acbc4f638e8d10436a5b5a7631', 1, '2026-11-05 00:02:03'),
('5f5b42a0101c900ea9c542e1b2571de4a78146c497add68b7c87e3461ac48ab5', 1, '2026-12-27 15:12:50'),
('602d2c2fed12990c71c059b7257c558b5eb9634c909c878ea6d86b6fa3f314fa', 1, '2026-12-10 19:32:06'),
('682a2dbff6fddc0d9d7854c32f49eefbbdcde289d74bfacef39dfce3de7c0903', 1, '2026-12-28 10:25:29'),
('69e8931917c83cfcda2ef970931d1ba35b0f55bf92079c9fec0ca9ba688e4374', 1, '2026-12-27 21:20:31'),
('6eef1120d2faf83edf25c8ffde95c9d6a3afe2b53e3e7a4af12bde3e67d30c7c', 1, '2026-12-12 11:59:52'),
('6f67c20e0cdef6a3578d32880ce1369aa324966c52c1638cfc1c590a08511f7a', 1, '2026-12-28 10:25:48'),
('77790cee2bfc01053cccbd65f48a8d32488e339fbfe98a32444b42662efca71b', 2, '2026-12-28 10:25:25'),
('79077dc40f62c548b278c7d20a5eba04247254f4ada7fa4d35c9aedbcd377d6a', 1, '2026-12-28 19:15:03'),
('7ac0aa71791081e2a0cb4bf4051d23b4b1fb84cab0c0bb73f2743d6b621ba436', 2, '2026-12-12 11:59:28'),
('828cd46155286e0d442084d36f37fe1a39e07967137fb1aa2185aa11c7b925b1', 3, '2026-12-10 16:10:23'),
('88adcab3f8808bf5cfed585c141a8376cb99f560db8b36357575768f27467d83', 1, '2026-12-27 21:33:14'),
('8ae83c623ae0027577bd401908a0f953a500203822d633100d5bc292e1904cab', 4, '2026-12-27 21:21:52'),
('9066c78ab74c2502878a05744b012b210be103d14186abbcb25605c3b1b7b734', 1, '2026-12-26 18:25:52'),
('941c34a849068100c78ec1050018c3a362a9c7f5255f9c0ffbeb8c9a69daf51e', 1, '2026-12-28 10:23:08'),
('960a6ac43435001217bf2497ce06d50252b3c6cf3e90cd93451a55b8f6e1f537', 1, '2026-12-28 10:27:31'),
('a23ad09f7f5451e4a77d855e79a7d48462104833b968b15771ddacd14f56b4d5', 1, '2026-12-27 21:23:12'),
('abe9830b033cd1a97714d4d74caaeb045761ed87bbc0375391db267df0fc1322', 3, '2026-12-10 16:20:23'),
('ac78bccae746613b82d9cb8f28ec6f6929d8388ad97aee1c5bfb7e3c031b7566', 1, '2026-12-27 13:58:28'),
('af98ce0f8c1f6310a1c2e72e8072d3ec4d3c330307d2b34e4e281d9b72ec118e', 1, '2026-12-28 10:22:14'),
('b02b989d49c64633b7315b9ea75e2f5a8b603c5f03581decaeb0ba53664c805b', 1, '2026-12-27 13:31:23'),
('b4b3426362173e3ac82ba4c6a11efc3736f9ae15e928be49f7c50cace0d789c2', 3, '2026-11-05 00:00:31'),
('b72e33b43e42a7f0f994647f1e7d9da6887e16500608a14896f80a29742c7f95', 1, '2026-11-05 00:01:23'),
('b7768de9d7827709e4551e2920658deafc985e51808511114c9f74f64ab24c4e', 1, '2026-12-27 13:59:09'),
('b79747c572812c2edcc63ed6af64b6a254b73e42851e086f85ae2db3b0c4c968', 1, '2026-11-04 22:06:57'),
('be3f48c27de098f9d374126abd15d2915f281b95ecce5847a9ac837a4b3080a4', 1, '2026-12-28 10:25:48'),
('bf402c23651fcfd70230dea718b98d666850a9b0b55d370514331694488e9989', 1, '2026-12-25 14:54:48'),
('c37f999227bc468254fc0f133dda85c5789d9b2d7dd418ab820083ea20f2fe9c', 1, '2026-12-10 19:32:06'),
('c3842415c332355d1a4f7d8ada2a76c218a355a77944e8c4f36ef3a62cfff273', 3, '2026-12-25 14:53:28'),
('c82c23872d98dc0672a10a7c80a7bb64a4f634274c2daad2bbe4cd01edcf831c', 1, '2026-12-28 19:15:03'),
('d9aacea6fd5686dee47ab26f62593b0b10c5c19eedf6d325f9df6524ac0ef379', 1, '2026-12-25 14:54:12'),
('d9b7b822ec253d359c77f0022809d85479b6c5ebbf9749419baba2d75d389f7e', 1, '2026-12-11 18:58:40'),
('dc215cc8767c6bfa2cf7036db37e5ec029deb62643f9c8f11617d3472bae8123', 1, '2026-11-05 00:00:41'),
('df3e78fbe3ca0697f5b1b7a99e4aedc5faebbb3130fdfc39282a6fc85c02463a', 1, '2026-12-27 21:21:19'),
('e130e323a1dcdff7387b83486dea3ee3f78890d9c5e4275fc2f099cc2a19af8b', 1, '2026-12-27 21:32:34'),
('e3289ee22363c10c5f307e9dad5ee00ba2ebc68f62131032972e55f0c6a7e086', 1, '2026-12-27 13:40:30'),
('e4dcbe90cef757fcaef78634a64fb861f17244d798fa5905ebbeba8915243800', 3, '2026-12-27 21:22:23'),
('e5cd3c7b6a48ffcee8b19d9fc30a29a9622aa4f8a17551ba1c93255d93722dc7', 1, '2026-12-28 10:27:31'),
('e5e07717e295bb90cb6a9d7aa3c878c55e87331e799a021b9774ffbac5092345', 1, '2026-11-04 22:00:58'),
('f67ede4feb12e64e026e267f752e1966752f3d80a540c665a5984f721b35de3f', 1, '2026-12-27 21:23:29'),
('f9aacfb44b229992d5e76fe4f95bfa0d039687ac5f6dc11f10b280297149365d', 1, '2026-12-28 10:25:29'),
('fa130ac5a41113309cfba4608ace0472a554420b3cdbff959bc05f24814dbe38', 1, '2026-11-04 22:06:39'),
('fa6091b22363ef65a9982d8d41226bc9839d477266e9f85538054eb6b3546a3c', 1, '2026-12-28 10:14:50'),
('ff3f19567eb7233e736af620197c7960dbff8475c1037ed78a71bedc3d5e3d85', 1, '2026-12-10 16:11:34');

-- --------------------------------------------------------

--
-- Table structure for table `battles`
--

CREATE TABLE `battles` (
  `id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `challenger_id` int(11) NOT NULL,
  `opponent_id` int(11) NOT NULL,
  `is_anonymous` tinyint(1) DEFAULT 0,
  `status` enum('pending','active','completed','declined','cancelled') DEFAULT 'pending',
  `challenger_score` decimal(8,2) DEFAULT NULL,
  `opponent_score` decimal(8,2) DEFAULT NULL,
  `challenger_time_seconds` int(11) DEFAULT NULL,
  `opponent_time_seconds` int(11) DEFAULT NULL,
  `winner_user_id` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `completed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `battles`
--

INSERT INTO `battles` (`id`, `quiz_id`, `challenger_id`, `opponent_id`, `is_anonymous`, `status`, `challenger_score`, `opponent_score`, `challenger_time_seconds`, `opponent_time_seconds`, `winner_user_id`, `created_at`, `completed_at`) VALUES
(1, 16, 38, 39, 0, 'completed', 5.00, 4.00, 95, 110, 38, '2026-12-11 18:22:19', '2026-12-11 18:22:19'),
(2, 17, 36, 37, 0, 'pending', NULL, NULL, NULL, NULL, NULL, '2026-12-11 18:22:19', NULL),
(3, 19, 5, 34, 0, 'completed', 9.00, 0.00, 10, 23, 5, '2026-12-27 13:41:44', '2026-12-27 13:45:05'),
(4, 19, 5, 34, 0, 'completed', 3.00, 3.00, 24, 13, 34, '2026-12-27 13:47:58', '2026-12-27 13:48:43'),
(5, 19, 5, 34, 0, 'completed', 0.00, 0.00, 20, 11, 34, '2026-12-27 15:04:12', '2026-12-27 15:05:01'),
(6, 21, 63, 65, 0, 'completed', 25.00, 20.00, 88, 102, 63, '2025-02-12 15:00:00', '2025-02-12 15:10:00'),
(7, 22, 59, 60, 0, 'completed', 25.00, 20.00, 74, 91, 59, '2025-04-08 16:20:00', '2025-04-08 16:28:00'),
(8, 24, 59, 65, 0, 'completed', 20.00, 25.00, 96, 89, 65, '2025-10-11 14:00:00', '2025-10-11 14:12:00'),
(9, 25, 34, 59, 0, 'completed', 20.00, 20.00, 118, 92, 59, '2025-12-03 18:00:00', '2025-12-03 18:10:00'),
(10, 28, 54, 61, 0, 'completed', 25.00, 20.00, 80, 95, 54, '2026-02-25 11:30:00', '2026-02-25 11:40:00'),
(11, 29, 58, 62, 0, 'completed', 20.00, 25.00, 104, 86, 62, '2026-04-02 15:40:00', '2026-04-02 15:52:00'),
(12, 30, 5, 59, 0, 'completed', 20.00, 25.00, 98, 82, 59, '2026-11-22 17:00:00', '2026-11-22 17:12:00'),
(13, 31, 60, 57, 0, 'active', 20.00, NULL, 84, NULL, NULL, '2026-12-26 19:00:00', NULL),
(14, 32, 47, 49, 0, 'pending', NULL, NULL, NULL, NULL, NULL, '2026-12-27 11:30:00', NULL),
(15, 33, 55, 62, 0, 'declined', NULL, NULL, NULL, NULL, NULL, '2026-12-19 16:00:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `battle_attempts`
--

CREATE TABLE `battle_attempts` (
  `id` int(11) NOT NULL,
  `battle_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `score` decimal(8,2) NOT NULL DEFAULT 0.00,
  `total_marks` decimal(8,2) NOT NULL DEFAULT 0.00,
  `correct_count` int(11) DEFAULT 0,
  `wrong_count` int(11) DEFAULT 0,
  `time_seconds` int(11) DEFAULT 0,
  `answers_json` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `battle_attempts`
--

INSERT INTO `battle_attempts` (`id`, `battle_id`, `user_id`, `score`, `total_marks`, `correct_count`, `wrong_count`, `time_seconds`, `answers_json`, `created_at`) VALUES
(1, 1, 38, 5.00, 5.00, 5, 0, 95, NULL, '2026-12-11 18:22:19'),
(2, 1, 39, 4.00, 5.00, 4, 1, 110, NULL, '2026-12-11 18:22:19'),
(3, 3, 34, 0.00, 15.00, 0, 3, 23, '[{\"qid\":98,\"ans\":\"A\",\"ok\":0,\"m\":0},{\"qid\":99,\"ans\":\"\",\"ok\":0,\"m\":0},{\"qid\":100,\"ans\":\"A\",\"ok\":0,\"m\":0},{\"qid\":101,\"ans\":\"\",\"ok\":0,\"m\":0},{\"qid\":102,\"ans\":\"C\",\"ok\":0,\"m\":0}]', '2026-12-27 13:44:47'),
(4, 3, 5, 9.00, 15.00, 3, 1, 10, '[{\"qid\":98,\"ans\":\"\",\"ok\":0,\"m\":0},{\"qid\":99,\"ans\":\"C\",\"ok\":1,\"m\":3},{\"qid\":100,\"ans\":\"D\",\"ok\":1,\"m\":3},{\"qid\":101,\"ans\":\"C\",\"ok\":1,\"m\":3},{\"qid\":102,\"ans\":\"B\",\"ok\":0,\"m\":0}]', '2026-12-27 13:45:05'),
(5, 4, 34, 3.00, 15.00, 1, 2, 13, '[{\"qid\":98,\"ans\":\"A\",\"ok\":0,\"m\":0},{\"qid\":99,\"ans\":\"\",\"ok\":0,\"m\":0},{\"qid\":100,\"ans\":\"C\",\"ok\":0,\"m\":0},{\"qid\":101,\"ans\":\"\",\"ok\":0,\"m\":0},{\"qid\":102,\"ans\":\"A\",\"ok\":1,\"m\":3}]', '2026-12-27 13:48:23'),
(6, 4, 5, 3.00, 15.00, 1, 4, 24, '[{\"qid\":98,\"ans\":\"A\",\"ok\":0,\"m\":0},{\"qid\":99,\"ans\":\"D\",\"ok\":0,\"m\":0},{\"qid\":100,\"ans\":\"C\",\"ok\":0,\"m\":0},{\"qid\":101,\"ans\":\"D\",\"ok\":0,\"m\":0},{\"qid\":102,\"ans\":\"A\",\"ok\":1,\"m\":3}]', '2026-12-27 13:48:43'),
(7, 5, 34, 0.00, 15.00, 0, 2, 11, '[{\"qid\":98,\"ans\":\"A\",\"ok\":0,\"m\":0},{\"qid\":99,\"ans\":\"\",\"ok\":0,\"m\":0},{\"qid\":100,\"ans\":\"\",\"ok\":0,\"m\":0},{\"qid\":101,\"ans\":\"\",\"ok\":0,\"m\":0},{\"qid\":102,\"ans\":\"B\",\"ok\":0,\"m\":0}]', '2026-12-27 15:04:39'),
(8, 5, 5, 0.00, 15.00, 0, 3, 20, '[{\"qid\":98,\"ans\":\"A\",\"ok\":0,\"m\":0},{\"qid\":99,\"ans\":\"\",\"ok\":0,\"m\":0},{\"qid\":100,\"ans\":\"B\",\"ok\":0,\"m\":0},{\"qid\":101,\"ans\":\"D\",\"ok\":0,\"m\":0},{\"qid\":102,\"ans\":\"\",\"ok\":0,\"m\":0}]', '2026-12-27 15:05:01'),
(9, 6, 63, 25.00, 25.00, 5, 0, 88, '{}', '2025-02-12 15:00:00'),
(10, 6, 65, 20.00, 25.00, 4, 1, 102, '{}', '2025-02-12 15:00:00'),
(11, 7, 59, 25.00, 25.00, 5, 0, 74, '{}', '2025-04-08 16:20:00'),
(12, 7, 60, 20.00, 25.00, 4, 1, 91, '{}', '2025-04-08 16:20:00'),
(13, 8, 59, 20.00, 25.00, 4, 1, 96, '{}', '2025-10-11 14:00:00'),
(14, 8, 65, 25.00, 25.00, 5, 0, 89, '{}', '2025-10-11 14:00:00'),
(15, 9, 34, 20.00, 25.00, 4, 1, 118, '{}', '2025-12-03 18:00:00'),
(16, 9, 59, 20.00, 25.00, 4, 1, 92, '{}', '2025-12-03 18:00:00'),
(17, 10, 54, 25.00, 25.00, 5, 0, 80, '{}', '2026-02-25 11:30:00'),
(18, 10, 61, 20.00, 25.00, 4, 1, 95, '{}', '2026-02-25 11:30:00'),
(19, 11, 58, 20.00, 25.00, 4, 1, 104, '{}', '2026-04-02 15:40:00'),
(20, 11, 62, 25.00, 25.00, 5, 0, 86, '{}', '2026-04-02 15:40:00'),
(21, 12, 5, 20.00, 25.00, 4, 1, 98, '{}', '2026-11-22 17:00:00'),
(22, 12, 59, 25.00, 25.00, 5, 0, 82, '{}', '2026-11-22 17:00:00'),
(23, 13, 60, 20.00, 25.00, 4, 1, 84, '{}', '2026-12-26 19:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `bookmarked_questions`
--

CREATE TABLE `bookmarked_questions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookmarked_questions`
--

INSERT INTO `bookmarked_questions` (`id`, `user_id`, `question_id`, `created_at`) VALUES
(1, 3, 16, '2026-09-13 11:32:12'),
(2, 3, 17, '2026-09-13 11:32:14'),
(3, 3, 11, '2026-09-13 11:33:10'),
(4, 3, 12, '2026-09-13 11:33:13'),
(5, 5, 103, '2026-12-12 11:58:07'),
(6, 59, 105, '2026-11-18 14:00:00'),
(7, 59, 111, '2026-11-18 14:00:00'),
(8, 60, 117, '2026-11-18 14:00:00'),
(9, 54, 140, '2026-11-18 14:00:00'),
(10, 57, 141, '2026-11-18 14:00:00'),
(11, 47, 106, '2026-11-18 14:00:00'),
(12, 49, 160, '2026-11-18 14:00:00'),
(13, 61, 162, '2026-11-18 14:00:00'),
(14, 62, 167, '2026-11-18 14:00:00'),
(15, 51, 121, '2026-11-18 14:00:00'),
(16, 53, 143, '2026-11-18 14:00:00'),
(17, 55, 146, '2026-11-18 14:00:00'),
(18, 65, 126, '2026-11-18 14:00:00'),
(19, 63, 110, '2026-11-18 14:00:00'),
(20, 5, 150, '2026-11-18 14:00:00'),
(21, 7, 152, '2026-11-18 14:00:00'),
(22, 34, 127, '2026-11-18 14:00:00'),
(23, 35, 128, '2026-11-18 14:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `college_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(50) DEFAULT 'bi-folder',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `college_id`, `name`, `description`, `icon`, `created_at`) VALUES
(1, NULL, 'ai and ml', '', 'bi-folder', '2026-09-12 15:43:31'),
(2, NULL, 'Automation', 'abcd', 'bi-folder', '2026-09-13 11:27:39'),
(3, NULL, 'THEORITICAL', '', 'bi-folder', '2026-09-13 15:31:50'),
(4, NULL, 'SecCat 451d143d', 'Security Test Category', 'bi-shield', '2026-10-11 16:51:11'),
(5, NULL, 'Subjects', '', 'bi-folder', '2026-10-30 15:23:17'),
(6, 1, 'Programming & Web', NULL, 'bi-folder', '2026-12-27 15:59:06'),
(7, 1, 'Database & Networks', NULL, 'bi-folder', '2026-12-27 15:59:06'),
(8, 1, 'Civil & Mechanical', NULL, 'bi-folder', '2026-12-27 15:59:06');

-- --------------------------------------------------------

--
-- Table structure for table `certificates`
--

CREATE TABLE `certificates` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('quiz','battle','tournament_champion','tournament_participant') NOT NULL,
  `ref_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `subtitle` varchar(200) DEFAULT NULL,
  `score_text` varchar(100) DEFAULT NULL,
  `certificate_code` varchar(40) NOT NULL,
  `issued_at` datetime DEFAULT current_timestamp(),
  `quiz_id` int(11) DEFAULT NULL,
  `result_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `certificates`
--

INSERT INTO `certificates` (`id`, `user_id`, `type`, `ref_id`, `title`, `subtitle`, `score_text`, `certificate_code`, `issued_at`, `quiz_id`, `result_id`) VALUES
(1, 3, 'quiz', 6, 'Pyton', 'Successfully completed the quiz.', 'Score: 2/2', 'QZ-2026-5BD55637', '2026-09-13 15:08:29', 6, 5),
(2, 7, 'quiz', 7, 'CHASM', 'Successfully completed the quiz.', 'Score: 2/5', 'QZ-2026-680AF3FC', '2026-10-29 18:40:02', 7, 9),
(8, 38, 'quiz', 20, 'PHP & MySQL Fundamentals', 'Government Polytechnic, Porbandar', '5/5 (100%)', 'QC-2026-004B06D4', '2026-12-11 18:22:19', 16, 20),
(9, 39, 'quiz', 21, 'PHP & MySQL Fundamentals', 'Government Polytechnic, Porbandar', '4/5 (80%)', 'QC-2026-A80B0FCD', '2026-12-11 18:22:19', 16, 21),
(10, 36, 'quiz', 23, 'DBMS & SQL Mastery', 'Government Polytechnic, Porbandar', '4/5 (80%)', 'QC-2026-B59DD26B', '2026-12-11 18:22:19', 17, 23),
(11, 37, 'quiz', 24, 'DBMS & SQL Mastery', 'Government Polytechnic, Porbandar', '5/5 (100%)', 'QC-2026-871743B9', '2026-12-11 18:22:19', 17, 24),
(12, 34, 'quiz', 25, 'C Programming Basics', 'Government Polytechnic, Porbandar', '4/5 (80%)', 'QC-2026-8C71A0E1', '2026-12-11 18:22:19', 18, 25),
(13, 5, 'quiz', 18, 'C Programming Basics', 'Successfully completed the quiz.', 'Score: 2/5', 'QZ-2026-B3109130', '2026-12-12 12:01:54', 18, 35),
(14, 5, 'tournament_champion', 1, 'Winter Coding Championship 2026', 'Crowned tournament champion.', 'Champion', 'TCH-2026-0B287C68', '2026-12-12 12:06:51', 0, 0),
(15, 36, 'tournament_participant', 1, 'Winter Coding Championship 2026', 'Competed with skill and sportsmanship.', 'Participant', 'TPR-2026-6326AD52', '2026-12-12 12:06:56', 0, 0),
(16, 37, 'tournament_participant', 1, 'Winter Coding Championship 2026', 'Competed with skill and sportsmanship.', 'Participant', 'TPR-2026-30022CDE', '2026-12-12 12:07:02', 0, 0),
(17, 39, 'tournament_participant', 1, 'Winter Coding Championship 2026', 'Competed with skill and sportsmanship.', 'Participant', 'TPR-2026-7CC3945D', '2026-12-12 12:07:08', 0, 0),
(18, 5, 'battle', 3, 'Software Testing', 'Won a head-to-head quiz battle.', 'Victory certificate', 'BTL-2026-210116AA', '2026-12-27 13:45:05', 0, 0),
(19, 34, 'battle', 4, 'Software Testing', 'Won a head-to-head quiz battle.', 'Victory certificate', 'BTL-2026-FA74B32E', '2026-12-27 13:48:43', 0, 0),
(20, 5, 'quiz', 19, 'Software Testing', 'Successfully completed the quiz.', 'Score: 6/15', 'QZ-2026-45EA54EB', '2026-12-27 14:04:44', 19, 36),
(21, 34, 'battle', 5, 'Software Testing', 'Won a head-to-head quiz battle.', 'Victory certificate', 'BTL-2026-937F3288', '2026-12-27 15:05:01', 0, 0),
(22, 63, 'quiz', 40, 'Quiz Excellence Certificate', 'Awarded for passing QuizCraft assessment', '25/25', 'QC-2Y-QZ-101', '2024-10-14 10:15:00', 21, 40),
(23, 64, 'quiz', 41, 'Quiz Excellence Certificate', 'Awarded for passing QuizCraft assessment', '20/25', 'QC-2Y-QZ-102', '2024-11-22 10:25:00', 23, 41),
(24, 65, 'quiz', 42, 'Quiz Excellence Certificate', 'Awarded for passing QuizCraft assessment', '20/25', 'QC-2Y-QZ-103', '2024-10-15 11:05:00', 21, 42),
(25, 59, 'quiz', 43, 'Quiz Excellence Certificate', 'Awarded for passing QuizCraft assessment', '25/25', 'QC-2Y-QZ-104', '2024-10-16 09:40:00', 21, 43),
(26, 60, 'quiz', 44, 'Quiz Excellence Certificate', 'Awarded for passing QuizCraft assessment', '20/25', 'QC-2Y-QZ-105', '2024-10-16 14:20:00', 21, 44),
(27, 63, 'quiz', 45, 'Quiz Excellence Certificate', 'Awarded for passing QuizCraft assessment', '25/25', 'QC-2Y-QZ-106', '2025-02-20 11:10:00', 22, 45),
(28, 65, 'quiz', 46, 'Quiz Excellence Certificate', 'Awarded for passing QuizCraft assessment', '20/25', 'QC-2Y-QZ-107', '2025-02-21 15:30:00', 22, 46),
(29, 66, 'quiz', 47, 'Quiz Excellence Certificate', 'Awarded for passing QuizCraft assessment', '20/25', 'QC-2Y-QZ-108', '2025-02-22 10:05:00', 22, 47),
(30, 59, 'quiz', 48, 'Quiz Excellence Certificate', 'Awarded for passing QuizCraft assessment', '25/25', 'QC-2Y-QZ-109', '2025-03-04 12:15:00', 22, 48),
(31, 36, 'quiz', 49, 'Quiz Excellence Certificate', 'Awarded for passing QuizCraft assessment', '15/25', 'QC-2Y-QZ-110', '2025-03-05 16:40:00', 22, 49),
(32, 37, 'quiz', 50, 'Quiz Excellence Certificate', 'Awarded for passing QuizCraft assessment', '20/25', 'QC-2Y-QZ-111', '2025-04-11 10:30:00', 21, 50),
(33, 38, 'quiz', 51, 'Quiz Excellence Certificate', 'Awarded for passing QuizCraft assessment', '20/25', 'QC-2Y-QZ-112', '2025-05-09 11:00:00', 22, 51),
(34, 63, 'battle', 6, 'Head-to-Head Battle Winner', '1v1 Arena Champion', 'Victory', 'QC-2Y-BT-113', '2025-02-12 15:10:00', NULL, NULL),
(35, 59, 'battle', 7, 'Head-to-Head Battle Winner', '1v1 Arena Champion', 'Victory', 'QC-2Y-BT-114', '2025-04-08 16:28:00', NULL, NULL),
(36, 65, 'battle', 8, 'Head-to-Head Battle Winner', '1v1 Arena Champion', 'Victory', 'QC-2Y-BT-115', '2025-10-11 14:12:00', NULL, NULL),
(37, 59, 'battle', 9, 'Head-to-Head Battle Winner', '1v1 Arena Champion', 'Victory', 'QC-2Y-BT-116', '2025-12-03 18:10:00', NULL, NULL),
(38, 54, 'battle', 10, 'Head-to-Head Battle Winner', '1v1 Arena Champion', 'Victory', 'QC-2Y-BT-117', '2026-02-25 11:40:00', NULL, NULL),
(39, 62, 'battle', 11, 'Head-to-Head Battle Winner', '1v1 Arena Champion', 'Victory', 'QC-2Y-BT-118', '2026-04-02 15:52:00', NULL, NULL),
(40, 59, 'battle', 12, 'Head-to-Head Battle Winner', '1v1 Arena Champion', 'Victory', 'QC-2Y-BT-119', '2026-11-22 17:12:00', NULL, NULL),
(41, 65, 'tournament_champion', 5, 'Tournament Champion', 'Monsoon Code Cup 2025', '1st Place', 'QC-2Y-TC-2025A', '2025-09-12 12:00:00', NULL, NULL),
(42, 59, 'tournament_participant', 5, 'Tournament Finalist', 'Monsoon Code Cup 2025', 'Runner-Up', 'QC-2Y-TP-2025B', '2025-09-12 12:00:00', NULL, NULL),
(43, 60, 'tournament_participant', 5, 'Tournament Participant', 'Monsoon Code Cup 2025', 'Semi-Finalist', 'QC-2Y-TP-2025C', '2025-09-12 12:00:00', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `section` varchar(20) DEFAULT NULL,
  `label` varchar(60) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`id`, `name`, `section`, `label`, `description`, `status`, `sort_order`, `created_at`) VALUES
(1, 'Sem 1', '', 'Sem 1', 'First Year-Sem 1', 'active', 2, '2026-08-06 21:37:57'),
(2, 'Sem 2', '', 'Sem 2', 'First Year-Sem 2', 'active', 3, '2026-08-06 21:37:57'),
(3, 'Sem 3', '', 'Sem 3', 'Second Year-Sem 3', 'active', 4, '2026-08-06 21:37:57'),
(4, 'Sem 4', '', 'Sem 4', 'Second Year-Sem 4', 'active', 5, '2026-08-06 21:37:57'),
(5, 'Sem 5', '', 'Sem 5', 'Last Year-Sem 5', 'active', 6, '2026-08-06 21:37:57'),
(6, 'Sem 6', '', 'Sem 6', 'Last Year-Sem 6', 'active', 7, '2026-08-06 21:37:57');

-- --------------------------------------------------------

--
-- Table structure for table `class_teachers`
--

CREATE TABLE `class_teachers` (
  `id` int(11) NOT NULL,
  `college_id` int(11) NOT NULL,
  `department_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `class_teachers`
--

INSERT INTO `class_teachers` (`id`, `college_id`, `department_id`, `class_id`, `teacher_id`) VALUES
(7, 1, 1, 1, 32),
(8, 1, 1, 3, 31),
(9, 1, 1, 5, 30),
(10, 1, 1, 2, 3),
(11, 1, 2, 3, 33),
(12, 1, 1, 4, 15),
(13, 1, 3, 1, 45),
(14, 1, 3, 3, 45),
(15, 1, 3, 5, 45),
(16, 1, 4, 1, 46),
(17, 1, 4, 3, 46),
(18, 1, 4, 5, 46);

-- --------------------------------------------------------

--
-- Table structure for table `colleges`
--

CREATE TABLE `colleges` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `colleges`
--

INSERT INTO `colleges` (`id`, `name`, `code`, `address`, `email`, `phone`, `status`, `created_at`, `updated_at`) VALUES
(1, 'gpp', '627', 'porbandar', 'gpp@gmail.com', '0280', 'active', '2026-09-12 09:52:06', '2026-12-11 12:57:28');

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `college_id` int(11) NOT NULL,
  `department_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `duration_semesters` int(11) NOT NULL DEFAULT 6,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `college_id`, `department_id`, `name`, `code`, `duration_semesters`, `status`, `created_at`) VALUES
(1, 1, 1, 'Diploma in Computer Engineering', 'CO', 6, 'active', '2026-12-11 18:22:19'),
(2, 1, 2, 'Diploma in Civil Engineering', 'CE', 6, 'active', '2026-12-11 18:22:19'),
(3, 1, 3, 'Diploma in Information Technology', 'IT', 6, 'active', '2024-06-15 10:00:00'),
(4, 1, 4, 'Diploma in Mechanical Engineering', 'ME', 6, 'active', '2024-06-15 10:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `data_exports`
--

CREATE TABLE `data_exports` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `actor_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `export_type` varchar(60) NOT NULL,
  `reason` varchar(1000) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `data_exports`
--

INSERT INTO `data_exports` (`id`, `actor_id`, `subject_id`, `export_type`, `reason`, `created_at`) VALUES
(1, 1, 63, 'graduation_pdf', '2025 Alumni transcript export', '2025-06-30 15:00:00'),
(2, 1, 64, 'graduation_pdf', '2025 Civil Alumni report', '2025-06-30 15:10:00'),
(3, 1, 65, 'graduation_pdf', '2026 Batch graduation PDF', '2026-06-28 11:00:00'),
(4, 1, 66, 'graduation_pdf', '2026 IT Alumni verification PDF', '2026-06-28 11:15:00'),
(5, 30, 59, 'monthly_pdf', 'Monthly progress report — Nov 2026', '2026-11-30 17:00:00'),
(6, 30, 60, 'monthly_pdf', 'Monthly progress report — Nov 2026', '2026-11-30 17:05:00'),
(7, 45, 54, 'monthly_pdf', 'Semester progress snapshot', '2026-12-15 16:20:00'),
(8, 46, 62, 'monthly_pdf', 'Mechanical dept top performers', '2026-12-18 14:00:00'),
(9, 1, 5, 'monthly_pdf', 'Student portfolio review', '2026-12-22 10:30:00'),
(10, 1, 36, 'alumni_archive', 'Batch 2026 archived bundle', '2026-12-26 11:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `college_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `hod_user_id` int(11) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `college_id`, `name`, `code`, `hod_user_id`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 'Computer', '07', 30, 'active', '2026-09-12 09:52:28', '2026-12-27 10:29:06'),
(2, 1, 'Civil', '06', 33, 'active', '2026-10-08 16:48:10', '2026-12-27 10:29:06'),
(3, 1, 'Information Technology', '16', 45, 'active', '2024-06-15 04:30:00', '2026-12-27 10:29:06'),
(4, 1, 'Mechanical', '19', 46, 'active', '2024-06-15 04:30:00', '2026-12-27 10:29:06');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `rating` int(1) NOT NULL DEFAULT 5,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`id`, `user_id`, `name`, `email`, `subject`, `message`, `rating`, `created_at`) VALUES
(1, 38, 'Kabir Rathod', 'kabir.student@quizcraft.test', 'Great Timed Exam Interface', 'The autosave and one-question-per-page mode worked smoothly without losing answers.', 5, '2026-12-11 18:22:19'),
(2, 37, 'Meera Gohil', 'meera.student@quizcraft.test', 'Certificate Verification', 'Instant QR certificate verification is very helpful for our portfolio.', 5, '2026-12-11 18:22:19'),
(3, 30, 'Prof. Kunal Thanki', 'kunal.teacher@quizcraft.test', 'Faculty Analytics', 'Weak spot analytics helps identify which topics need extra revision.', 4, '2026-12-11 18:22:19'),
(4, 63, 'Parth Pandya', 'parth.alumni25@quizcraft.test', 'Great graduation PDF report!', 'My alumni report and certificates helped me during placement interviews.', 5, '2025-06-28 16:00:00'),
(5, 64, 'Krutika Barot', 'krutika.alumni25@quizcraft.test', 'Clean exam experience', 'Smooth timer and instant result breakdowns after submission.', 5, '2025-06-29 12:30:00'),
(6, 30, 'Prof. Kunal Thanki', 'kunal.teacher@quizcraft.test', 'Security monitoring works reliably', 'Webcam motion snapshots and tab-switch logs saved huge grading effort.', 5, '2025-11-20 14:15:00'),
(7, 31, 'Prof. Priya Mehta', 'priya.teacher@quizcraft.test', 'Easy DBMS question bank', 'Bulk organizing MCQs by semester made mid-sem exams fast to launch.', 4, '2026-01-18 11:20:00'),
(8, 45, 'Prof. Dhruv Solanki', 'dhruv.teacher@quizcraft.test', 'Love the new academic calendar UI', 'Simple semester cards and auto-promotion rules are much clearer now.', 5, '2026-08-14 10:45:00'),
(9, 59, 'Krishnaba Jadeja', 'krishna.sem5@quizcraft.test', 'Battles & Tournaments are fun', 'Competed with classmates in 1v1 duels before exams — boosted confidence!', 5, '2026-09-20 18:10:00'),
(10, 54, 'Siddharth Patel', 'siddharth.sem3@quizcraft.test', 'AI Tutor explanations', 'Step-by-step SQL normalization examples cleared my doubts quickly.', 5, '2026-10-08 19:25:00'),
(11, 60, 'Vivek Bapodara', 'vivek.sem5@quizcraft.test', 'Screen share instructions', 'Very clear grant button; works smoothly on Chrome and Edge.', 4, '2026-11-12 15:00:00'),
(12, 57, 'Priyanshi Solanki', 'priyanshi.sem4@quizcraft.test', 'Mobile layout feedback', 'Leaderboard looks great on phone; would love dark mode tweak on tables.', 4, '2026-11-29 20:10:00'),
(13, 65, 'Nikhil Sondarva', 'nikhil.alumni26@quizcraft.test', 'Verified QR certificate', 'QR verification on certificates is super professional for resumes.', 5, '2026-06-24 17:30:00'),
(14, 47, 'Riya Makwana', 'riya.sem1@quizcraft.test', 'Helpful practice packs', 'Offline practice mode helped me revise C programming without internet.', 5, '2026-12-05 12:15:00'),
(15, 56, 'Jaydeep Parmar', 'jaydeep.sem3@quizcraft.test', 'Minor loading delay', 'Slightly slow when loading screenshots on weak 4G, otherwise great.', 3, '2026-12-14 16:40:00'),
(16, 46, 'Prof. Neha Trivedi', 'neha.teacher@quizcraft.test', 'Useful detention & review workflow', 'Result review approvals keep grading transparent for students.', 5, '2026-12-23 11:50:00');

-- --------------------------------------------------------

--
-- Table structure for table `learning_alerts`
--

CREATE TABLE `learning_alerts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `alert_day` date NOT NULL,
  `reason` varchar(500) NOT NULL,
  `state` enum('open','reviewed','resolved') NOT NULL DEFAULT 'open',
  `reviewed_by` int(11) DEFAULT NULL,
  `note` varchar(1000) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `learning_alerts`
--

INSERT INTO `learning_alerts` (`id`, `user_id`, `alert_day`, `reason`, `state`, `reviewed_by`, `note`, `created_at`, `updated_at`) VALUES
(1, 3, '2026-09-12', 'Recent quiz average is below the configured learning threshold.', 'reviewed', 2, 'needs to improve', '2026-09-12 16:01:42', '2026-09-13 11:35:11'),
(5, 3, '2026-09-13', 'Recent quiz average is below the configured learning threshold.', 'reviewed', 2, 'Needs to improve', '2026-09-13 11:06:09', '2026-09-13 11:34:53'),
(54, 7, '2026-10-29', 'Recent quiz average is below the configured learning threshold.', 'open', NULL, NULL, '2026-10-29 18:35:51', '2026-10-29 18:35:51'),
(60, 7, '2026-10-30', 'Recent quiz average is below the configured learning threshold.', 'open', NULL, NULL, '2026-10-30 14:34:32', '2026-10-30 14:34:32'),
(61, 3, '2026-10-30', 'Recent quiz average is below the configured learning threshold. No quiz submission in the last 14 days.', 'open', NULL, NULL, '2026-10-30 14:34:32', '2026-10-30 14:34:32'),
(87, 7, '2026-11-04', 'Recent quiz average is below the configured learning threshold.', 'open', NULL, NULL, '2026-11-04 21:52:05', '2026-11-04 21:52:05'),
(92, 5, '2026-11-04', 'Recent quiz average is below the configured learning threshold.', 'open', NULL, NULL, '2026-11-04 23:52:16', '2026-11-04 23:52:16'),
(93, 7, '2026-12-10', 'Recent quiz average is below the configured learning threshold. No quiz submission in the last 14 days.', 'open', NULL, NULL, '2026-12-10 15:37:42', '2026-12-10 15:37:42'),
(100, 5, '2026-12-10', 'Recent quiz average is below the configured learning threshold. No quiz submission in the last 14 days.', 'open', NULL, NULL, '2026-12-10 19:28:05', '2026-12-10 19:28:05'),
(108, 5, '2026-12-12', 'Recent quiz average is below the configured learning threshold.', 'open', NULL, NULL, '2026-12-12 11:35:37', '2026-12-12 11:35:37'),
(118, 5, '2026-12-26', 'Recent quiz average is below the configured learning threshold. No quiz submission in the last 14 days.', 'open', NULL, NULL, '2026-12-26 19:15:21', '2026-12-26 19:15:21'),
(120, 5, '2026-12-27', 'Recent quiz average is below the configured learning threshold. No quiz submission in the last 14 days.', 'open', NULL, NULL, '2026-12-27 13:25:16', '2026-12-27 13:25:16'),
(124, 34, '2026-12-27', 'Recent quiz average is below the configured learning threshold.', 'open', NULL, NULL, '2026-12-27 14:56:13', '2026-12-27 14:56:13'),
(129, 67, '2025-10-28', 'Score dropped below 40% in Java OOP assessment (20%).', 'resolved', 31, 'Conducted remedial lab session.', '2025-10-29 09:00:00', '2025-10-29 09:00:00'),
(130, 67, '2026-05-08', 'Second consecutive failure in DSA (20%) with 2 tab switches.', 'reviewed', 30, 'Recommended for detention review.', '2026-05-09 10:00:00', '2026-05-09 10:00:00'),
(131, 68, '2026-04-14', 'Auto-submitted exam after 3 tab switches & webcam warnings.', 'reviewed', 33, 'Student temporarily quiz-blocked pending parent meeting.', '2026-04-15 09:30:00', '2026-04-15 09:30:00'),
(132, 48, '2026-08-26', 'Low initial score in Engineering Mechanics (60% — borderline).', 'open', NULL, NULL, '2026-08-27 09:00:00', '2026-08-27 09:00:00'),
(133, 50, '2026-09-22', 'Needs extra revision on welding & CNC metrology topics.', 'open', NULL, NULL, '2026-09-23 10:00:00', '2026-09-23 10:00:00'),
(134, 35, '2025-11-19', 'Tab switch warning logged during DSA Mid-Sem.', 'resolved', 31, 'Minor notification popup explained by student.', '2025-11-20 11:00:00', '2025-11-20 11:00:00'),
(135, 7, '2026-11-11', 'Auto-submit triggered during PHP Proctored Exam.', 'open', NULL, NULL, '2026-11-12 09:15:00', '2026-11-12 09:15:00'),
(136, 56, '2026-12-14', 'Reported mobile screenshot upload lag.', 'open', NULL, NULL, '2026-12-15 09:00:00', '2026-12-15 09:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `learning_doubts`
--

CREATE TABLE `learning_doubts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `question_id` int(11) DEFAULT NULL,
  `message` text NOT NULL,
  `response` text DEFAULT NULL,
  `state` enum('open','answered','resolved') NOT NULL DEFAULT 'open',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `learning_doubts`
--

INSERT INTO `learning_doubts` (`id`, `user_id`, `teacher_id`, `category_id`, `question_id`, `message`, `response`, `state`, `created_at`, `updated_at`) VALUES
(1, 5, 1, 1, NULL, 'Didn t Understand how i Answer', 'You need to Revision of Topics NA dWHich You give a Answer You need to Improve its Corretency So bEtter Results Can Better YOur Answer', 'resolved', '2026-11-04 21:54:51', '2026-11-04 21:56:08'),
(3, 59, 30, 6, 150, 'Should we always use hash_equals() when checking CSRF tokens?', 'Yes — standard == comparison is vulnerable to timing attacks; hash_equals() runs in constant time.', 'resolved', '2026-11-07 14:20:00', '2026-11-07 14:20:00'),
(4, 54, 45, 6, 140, 'When should an API return 409 Conflict instead of 400?', 'Return 409 when input syntax is valid but conflicts with existing state, e.g., duplicate email registration.', 'answered', '2026-12-18 11:10:00', '2026-12-18 11:10:00'),
(5, 47, 32, 6, 105, 'Confused between *ptr and &var in C pointers.', '&var gives the memory address; *ptr dereferences the pointer to read/write the value at that address.', 'resolved', '2026-08-25 16:00:00', '2026-08-25 16:00:00'),
(6, 55, 46, 8, 145, 'Why is Carnot efficiency never achieved in real engines?', 'Real engines suffer friction, finite-rate heat transfer and irreversible combustion.', 'answered', '2026-03-20 12:30:00', '2026-03-20 12:30:00'),
(7, 61, 45, 6, 160, 'Does Docker container restart lose database files?', 'Only if stored inside the container writable layer. Always mount a named volume for persistent DB data.', 'open', '2026-12-26 16:20:00', '2026-12-26 16:20:00'),
(8, 57, 30, 7, 155, 'How do we quickly calculate usable hosts for a /26 subnet?', NULL, 'open', '2026-12-27 09:40:00', '2026-12-27 09:40:00'),
(9, 48, 33, 8, 115, 'Can friction force exceed μN on a static body?', 'Static friction adjusts up to max μs·N; it cannot exceed limiting friction before motion begins.', 'resolved', '2026-08-28 10:15:00', '2026-08-28 10:15:00'),
(10, 62, 46, 8, 165, 'What causes porosity vs blowholes in sand casting?', NULL, 'open', '2026-12-25 15:30:00', '2026-12-25 15:30:00'),
(11, 51, 32, 6, 120, 'Can an abstract class in Java contain a constructor?', 'Yes, subclasses invoke it via super() to initialize common fields.', 'answered', '2026-10-12 13:45:00', '2026-10-12 13:45:00'),
(12, 53, 45, 6, 141, 'Why does PATCH differ from PUT?', 'PUT replaces the entire resource; PATCH applies a partial update.', 'resolved', '2026-12-16 17:10:00', '2026-12-16 17:10:00');

-- --------------------------------------------------------

--
-- Table structure for table `learning_reminders`
--

CREATE TABLE `learning_reminders` (
  `user_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `sent_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `learning_reminders`
--

INSERT INTO `learning_reminders` (`user_id`, `quiz_id`, `sent_at`) VALUES
(5, 34, '2026-12-26 09:00:00'),
(7, 34, '2026-12-26 09:00:00'),
(47, 36, '2026-12-26 09:00:00'),
(49, 36, '2026-12-26 09:00:00'),
(52, 35, '2026-12-26 09:00:00'),
(57, 35, '2026-12-26 09:00:00'),
(58, 36, '2026-12-26 09:00:00'),
(59, 34, '2026-12-26 09:00:00'),
(60, 34, '2026-12-26 09:00:00'),
(61, 34, '2026-12-26 09:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `learning_resources`
--

CREATE TABLE `learning_resources` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `title` varchar(180) NOT NULL,
  `notes` text DEFAULT NULL,
  `url` varchar(2048) DEFAULT NULL,
  `stored_file` varchar(100) DEFAULT NULL,
  `original_name` varchar(180) DEFAULT NULL,
  `mime` varchar(80) DEFAULT NULL,
  `file_size` int(11) DEFAULT NULL,
  `active` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `learning_resources`
--

INSERT INTO `learning_resources` (`id`, `category_id`, `teacher_id`, `title`, `notes`, `url`, `stored_file`, `original_name`, `mime`, `file_size`, `active`, `created_at`) VALUES
(1, 5, 30, 'PHP Official Documentation & Security Guide', 'Reference guide for prepared statements and password_hash().', 'https://www.php.net/manual/en/', NULL, NULL, NULL, NULL, 1, '2026-12-11 18:22:19'),
(2, 5, 31, 'SQL Normalization & Indexing Notes', 'Quick revision sheet for 1NF, 2NF, 3NF, and BCNF.', 'https://dev.mysql.com/doc/', NULL, NULL, NULL, NULL, 1, '2026-12-11 18:22:19'),
(3, 5, 32, 'C Pointers & Memory Cheat Sheet', 'Examples of pointers, arrays, and dynamic allocation.', 'https://en.cppreference.com/w/c', NULL, NULL, NULL, NULL, 0, '2026-12-11 18:22:19'),
(6, 1, 1, 'xc xv', '', 'https://robocraze.com/products/ldr-sensor-module', NULL, NULL, NULL, NULL, 1, '2026-12-11 18:53:40'),
(7, 6, 30, 'PHP 8.2+ Prepared Statements Cheat Sheet', 'Official MySQLi reference and security checklist.', 'https://www.php.net/manual/en/mysqli.quickstart.prepared-statements.php', NULL, NULL, NULL, NULL, 1, '2026-07-20 10:00:00'),
(8, 7, 31, 'SQL Normalization Visual Guide (1NF–BCNF)', 'Step-by-step worked examples for diploma students.', 'https://developer.mozilla.org/en-US/docs/Glossary/SQL', NULL, NULL, NULL, NULL, 1, '2025-08-12 11:00:00'),
(9, 6, 45, 'REST API Design Best Practices', 'HTTP status codes, validation & pagination standards.', 'https://restfulapi.net/', NULL, NULL, NULL, NULL, 1, '2026-02-01 09:30:00'),
(10, 8, 33, 'IS 1199 Concrete Slump Test Notes', 'Standard lab steps and water-cement ratio chart.', 'https://en.wikipedia.org/wiki/Concrete_slump_test', NULL, NULL, NULL, NULL, 1, '2025-09-15 10:15:00'),
(11, 8, 46, 'Thermodynamics Steam Tables Primer', 'Formula sheet for Carnot, Otto and Diesel cycles.', 'https://en.wikipedia.org/wiki/Laws_of_thermodynamics', NULL, NULL, NULL, NULL, 1, '2026-03-01 10:00:00'),
(12, 7, 30, 'OWASP Top 10 Web Security Handbook', 'Essential reference before Cyber Security Final Exam.', 'https://owasp.org/www-project-top-ten/', NULL, NULL, NULL, NULL, 1, '2026-12-02 09:00:00'),
(13, 6, 32, 'C Pointers & Memory Layout Notes', 'Diagrams showing stack vs heap allocation.', 'https://en.cppreference.com/w/c', NULL, NULL, NULL, NULL, 1, '2024-09-05 09:00:00'),
(14, 6, 45, 'Docker & Git Quick Start', 'Commands used in DevOps lab practicals.', 'https://docs.docker.com/get-started/', NULL, NULL, NULL, NULL, 1, '2026-11-18 11:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `learning_settings`
--

CREATE TABLE `learning_settings` (
  `id` tinyint(4) NOT NULL,
  `enabled` tinyint(4) NOT NULL DEFAULT 1,
  `passing_percent` int(11) NOT NULL DEFAULT 60,
  `daily_limit` int(11) NOT NULL DEFAULT 5,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `learning_settings`
--

INSERT INTO `learning_settings` (`id`, `enabled`, `passing_percent`, `daily_limit`, `updated_by`, `updated_at`) VALUES
(1, 1, 60, 5, NULL, '2026-09-12 15:14:45');

-- --------------------------------------------------------

--
-- Table structure for table `live_answers`
--

CREATE TABLE `live_answers` (
  `room_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `question_index` int(11) NOT NULL,
  `choice` char(1) NOT NULL,
  `is_correct` tinyint(4) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `live_answers`
--

INSERT INTO `live_answers` (`room_id`, `user_id`, `question_index`, `choice`, `is_correct`, `created_at`) VALUES
(1, 3, 0, 'A', 1, '2026-09-13 11:47:20'),
(1, 3, 1, 'D', 0, '2026-09-13 11:51:25'),
(2, 3, 0, 'A', 0, '2026-09-13 11:49:54'),
(7, 5, 0, 'A', 1, '2026-12-27 13:26:23'),
(8, 5, 0, 'B', 0, '2026-12-10 11:07:00'),
(8, 59, 0, 'C', 1, '2026-12-10 11:07:00'),
(8, 60, 0, 'C', 1, '2026-12-10 11:07:00'),
(9, 54, 0, 'B', 1, '2026-12-10 11:07:00'),
(9, 61, 0, 'B', 1, '2026-12-10 11:07:00');

-- --------------------------------------------------------

--
-- Table structure for table `live_members`
--

CREATE TABLE `live_members` (
  `room_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'approved',
  `joined_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `live_members`
--

INSERT INTO `live_members` (`room_id`, `user_id`, `status`, `joined_at`) VALUES
(1, 3, 'approved', '2026-09-13 11:46:58'),
(2, 3, 'approved', '2026-09-13 11:49:33'),
(3, 3, 'approved', '2026-09-13 14:39:29'),
(7, 5, 'approved', '2026-12-27 13:25:30'),
(8, 5, 'approved', '2026-12-10 11:05:00'),
(8, 7, 'approved', '2026-12-10 11:05:00'),
(8, 59, 'approved', '2026-12-10 11:05:00'),
(8, 60, 'approved', '2026-12-10 11:05:00'),
(9, 49, 'approved', '2026-12-10 11:05:00'),
(9, 54, 'approved', '2026-12-10 11:05:00'),
(9, 61, 'approved', '2026-12-10 11:05:00'),
(10, 57, 'approved', '2026-12-10 11:05:00'),
(10, 59, 'approved', '2026-12-10 11:05:00'),
(10, 60, 'approved', '2026-12-10 11:05:00');

-- --------------------------------------------------------

--
-- Table structure for table `live_rooms`
--

CREATE TABLE `live_rooms` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `join_code` char(6) NOT NULL,
  `state` enum('waiting','active','closed') NOT NULL DEFAULT 'waiting',
  `questions_json` longtext NOT NULL,
  `question_index` int(11) NOT NULL DEFAULT 0,
  `seconds_per_question` int(11) NOT NULL DEFAULT 45,
  `question_deadline` datetime DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `live_rooms`
--

INSERT INTO `live_rooms` (`id`, `teacher_id`, `quiz_id`, `join_code`, `state`, `questions_json`, `question_index`, `seconds_per_question`, `question_deadline`, `expires_at`, `created_at`) VALUES
(1, 2, 5, '8FA75B', 'active', '[{\"id\":16,\"question_text\":\"In a typical PLC scan cycle, which of the following statements best describes the relationship between the scan time and deterministic real\\u2011time control requirements?\",\"option_a\":\"The scan time must be constant and shorter than the smallest control loop period to guarantee deterministic behavior.\",\"option_b\":\"The scan time can vary, but the PLC guarantees that input sampling occurs at the start of each scan regardless of execution time.\",\"option_c\":\"A variable scan time is acceptable as long as the PLC inserts a wait state to align the end of the cycle with a fixed period.\",\"option_d\":\"Deterministic control is achieved by prioritizing output updates over input processing within the scan.\",\"correct_option\":\"A\",\"explanation\":\"Deterministic control requires a fixed, known scan time that is shorter than the fastest loop period; otherwise timing jitter can violate real\\u2011time constraints.\"},{\"id\":17,\"question_text\":\"Which property distinguishes the RRT* algorithm from the basic Rapidly\\u2011exploring Random Tree (RRT) in robot path planning?\",\"option_a\":\"RRT* guarantees asymptotic optimality of the path cost as the number of samples approaches infinity.\",\"option_b\":\"RRT* expands the tree using a deterministic grid rather than random sampling.\",\"option_c\":\"RRT* eliminates the need for collision checking by using probabilistic safety margins.\",\"option_d\":\"RRT* can only be applied to holonomic robots, whereas RRT works for non\\u2011holonomic systems.\",\"correct_option\":\"A\",\"explanation\":\"RRT* improves upon RRT by rewiring the tree to achieve asymptotic optimality, meaning the solution converges to the optimal path with enough samples.\"},{\"id\":18,\"question_text\":\"In a distributed automation system employing the Raft consensus algorithm, which of the following events triggers a leader election?\",\"option_a\":\"A follower does not receive a heartbeat from the current leader within its election timeout.\",\"option_b\":\"A candidate receives a majority of AppendEntries RPC responses.\",\"option_c\":\"A leader receives a client request that cannot be appended to its log.\",\"option_d\":\"A follower detects a log entry with a higher term than its own.\",\"correct_option\":\"A\",\"explanation\":\"Raft initiates a new election when a follower\'s election timeout expires without receiving a heartbeat, prompting it to become a candidate.\"},{\"id\":19,\"question_text\":\"When verifying a model\\u2011based design of a safety\\u2011critical controller using Linear Temporal Logic (LTL), which of the following specifications expresses that \\\"the emergency stop signal is eventually asserted after a fault is detected\\\"?\",\"option_a\":\"G ( fault_detected \\u2192 F emergency_stop )\",\"option_b\":\"F ( fault_detected \\u2227 X emergency_stop )\",\"option_c\":\"G ( emergency_stop \\u2192 F fault_detected )\",\"option_d\":\"X ( fault_detected \\u2192 G emergency_stop )\",\"correct_option\":\"A\",\"explanation\":\"The LTL formula G ( fault_detected \\u2192 F emergency_stop ) states that globally, whenever a fault is detected, it is eventually followed by an emergency stop.\"},{\"id\":20,\"question_text\":\"In OPC UA\'s security model, which layer is primarily responsible for ensuring message integrity and confidentiality during communication?\",\"option_a\":\"Secure Channel\",\"option_b\":\"Session\",\"option_c\":\"Subscription\",\"option_d\":\"Endpoint\",\"correct_option\":\"A\",\"explanation\":\"The Secure Channel layer establishes encryption and signing, providing confidentiality and integrity for all messages exchanged over it.\"}]', 1, 45, '2026-09-13 11:51:33', '2026-09-13 15:46:33', '2026-09-13 11:46:33'),
(2, 2, 3, 'C3B5F5', 'closed', '[{\"id\":6,\"question_text\":\"Which of the following statements about the \'final\' keyword in Java is true?\",\"option_a\":\"A final variable can be reassigned after its initial assignment.\",\"option_b\":\"A final method can be overridden in a subclass.\",\"option_c\":\"A final class cannot be subclassed.\",\"option_d\":\"A final parameter can be modified within the method body.\",\"correct_option\":\"C\",\"explanation\":\"A class declared as final cannot be extended, preventing inheritance.\"},{\"id\":7,\"question_text\":\"What will be the output of the following code snippet?\\n\\nint[] arr = {1, 2, 3, 4};\\nSystem.out.println(arr[2]);\",\"option_a\":\"2\",\"option_b\":\"3\",\"option_c\":\"4\",\"option_d\":\"Compilation error\",\"correct_option\":\"B\",\"explanation\":\"Array indices start at 0, so arr[2] refers to the third element, which is 3.\"},{\"id\":8,\"question_text\":\"Which access modifier allows a class member to be accessed from any other class in the same package and also from subclasses in different packages?\",\"option_a\":\"private\",\"option_b\":\"default (package\\u2011private)\",\"option_c\":\"protected\",\"option_d\":\"public\",\"correct_option\":\"C\",\"explanation\":\"The protected modifier provides package access and also allows access from subclasses outside the package.\"},{\"id\":9,\"question_text\":\"What is the result of the expression \\\"Hello\\\" + 5 + 3 in Java?\",\"option_a\":\"\\\"Hello8\\\"\",\"option_b\":\"\\\"Hello53\\\"\",\"option_c\":\"\\\"Hello35\\\"\",\"option_d\":\"Compilation error\",\"correct_option\":\"B\",\"explanation\":\"String concatenation is evaluated left\\u2011to\\u2011right, so \\\"Hello\\\" + 5 yields \\\"Hello5\\\", then + 3 yields \\\"Hello53\\\".\"},{\"id\":10,\"question_text\":\"Which of the following correctly creates an immutable List containing the elements \\\"A\\\", \\\"B\\\", and \\\"C\\\" in Java 9 or later?\",\"option_a\":\"List<String> list = List.of(\\\"A\\\", \\\"B\\\", \\\"C\\\");\",\"option_b\":\"List<String> list = Arrays.asList(\\\"A\\\", \\\"B\\\", \\\"C\\\");\",\"option_c\":\"List<String> list = new ArrayList<>(Arrays.asList(\\\"A\\\", \\\"B\\\", \\\"C\\\"));\",\"option_d\":\"List<String> list = Collections.unmodifiableList(Arrays.asList(\\\"A\\\", \\\"B\\\", \\\"C\\\"));\",\"correct_option\":\"A\",\"explanation\":\"List.of creates an immutable list directly; the other options produce mutable lists or require extra steps.\"}]', 3, 20, '2026-09-13 11:51:53', '2026-09-13 15:49:06', '2026-09-13 11:49:06'),
(3, 2, 4, 'C82ACA', 'active', '[{\"id\":11,\"question_text\":\"Which of the following is the correct way to print \\\"Hello, World!\\\" in Python?\",\"option_a\":\"print(\\\"Hello, World!\\\")\",\"option_b\":\"echo \\\"Hello, World!\\\"\",\"option_c\":\"Console.WriteLine(\\\"Hello, World!\\\")\",\"option_d\":\"printf(\\\"Hello, World!\\\")\",\"correct_option\":\"A\",\"explanation\":\"Python uses the print() function to output text.\"},{\"id\":12,\"question_text\":\"What is the correct file extension for a Python script?\",\"option_a\":\".py\",\"option_b\":\".txt\",\"option_c\":\".java\",\"option_d\":\".exe\",\"correct_option\":\"A\",\"explanation\":\"Python source files typically end with .py.\"},{\"id\":13,\"question_text\":\"Which of these data types is mutable in Python?\",\"option_a\":\"list\",\"option_b\":\"tuple\",\"option_c\":\"string\",\"option_d\":\"int\",\"correct_option\":\"A\",\"explanation\":\"Lists can be modified after creation, unlike tuples, strings, and integers.\"},{\"id\":14,\"question_text\":\"How do you start a comment in Python?\",\"option_a\":\"# This is a comment\",\"option_b\":\"\\/\\/ This is a comment\",\"option_c\":\"\\/* This is a comment *\\/\",\"option_d\":\"<!-- This is a comment -->\",\"correct_option\":\"A\",\"explanation\":\"Python uses the hash symbol (#) for single-line comments.\"},{\"id\":15,\"question_text\":\"What will be the output of the following code?\\n\\nx = 5\\nx += 3\\nprint(x)\",\"option_a\":\"8\",\"option_b\":\"5\",\"option_c\":\"3\",\"option_d\":\"Error\",\"correct_option\":\"A\",\"explanation\":\"The += operator adds 3 to x, resulting in 8.\"}]', 0, 30, '2026-09-13 14:40:11', '2026-09-13 18:37:43', '2026-09-13 14:37:43'),
(7, 3, 2, '7C76F8', 'closed', '[{\"id\":1,\"question_text\":\"Which of the following statements about Python\'s default mutable arguments is true?\",\"option_a\":\"The default value is evaluated only once when the function is defined.\",\"option_b\":\"The default value is re-evaluated each time the function is called.\",\"option_c\":\"Mutable defaults are automatically copied for each call.\",\"option_d\":\"Python raises a TypeError if a mutable object is used as a default.\",\"correct_option\":\"A\",\"explanation\":\"Default values are evaluated at function definition time, so a mutable default like a list retains changes across calls.\"},{\"id\":2,\"question_text\":\"What will be the output of the following code?\\n\\n```python\\nimport itertools\\nresult = list(itertools.islice((x*x for x in range(10)), 3, 6))\\nprint(result)\\n```\",\"option_a\":\"[9, 16, 25]\",\"option_b\":\"[4, 9, 16]\",\"option_c\":\"[16, 25, 36]\",\"option_d\":\"[25, 36, 49]\",\"correct_option\":\"C\",\"explanation\":\"islice starts at index 3 (0\\u2011based) and stops before 6, yielding squares of 3, 4, and 5: 9, 16, 25? Actually squares: 3^2=9, 4^2=16, 5^2=25. Wait index 3 corresponds to x=3, so result is [9,16,25]. The correct option is the first one. Correction: the correct answer is option 0.\"},{\"id\":3,\"question_text\":\"Which of the following will correctly create a dictionary that maps each character in the string \\\"abc\\\" to its ASCII value?\",\"option_a\":\"{c: ord(c) for c in \\\"abc\\\"}\",\"option_b\":\"{c: ord(c) for c in [\'a\', \'b\', \'c\']}\",\"option_c\":\"dict(zip(\'abc\', map(ord, \'abc\')))\",\"option_d\":\"All of the above\",\"correct_option\":\"D\",\"explanation\":\"All three snippets produce {\'a\': 97, \'b\': 98, \'c\': 99}.\"},{\"id\":4,\"question_text\":\"In Python\'s asyncio library, which method is used to schedule a coroutine to run as soon as possible on the event loop?\",\"option_a\":\"loop.run_until_complete()\",\"option_b\":\"asyncio.create_task()\",\"option_c\":\"loop.call_soon()\",\"option_d\":\"asyncio.gather()\",\"correct_option\":\"B\",\"explanation\":\"asyncio.create_task() wraps a coroutine in a Task and schedules it for execution on the running event loop.\"},{\"id\":5,\"question_text\":\"Consider the following code:\\n\\n```python\\nclass A:\\n    def __init__(self):\\n        self.val = 1\\n    def __add__(self, other):\\n        return self.val + other.val\\n\\nclass B(A):\\n    def __init__(self):\\n        super().__init__()\\n        self.val = 2\\n\\nx = A()\\ny = B()\\nprint(x + y)\\n```\",\"option_a\":\"1\",\"option_b\":\"2\",\"option_c\":\"3\",\"option_d\":\"TypeError\",\"correct_option\":\"C\",\"explanation\":\"A.__add__ adds the \'val\' attributes of both objects: 1 + 2 = 3.\"}]', 1, 45, '2026-12-27 13:28:04', '2026-12-27 17:23:21', '2026-12-27 13:23:21'),
(8, 30, 30, 'PHP26A', 'closed', '[]', 5, 45, NULL, '2026-11-15 12:00:00', '2026-11-15 10:00:00'),
(9, 45, 32, 'DEV26B', 'closed', '[]', 5, 40, NULL, '2026-12-10 13:00:00', '2026-12-10 11:00:00'),
(10, 30, 31, 'NET27W', 'waiting', '[]', 0, 45, NULL, '2027-01-31 18:00:00', '2026-12-27 10:30:00');

-- --------------------------------------------------------

--
-- Table structure for table `login_otps`
--

CREATE TABLE `login_otps` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `otp_hash` varchar(255) NOT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `ip_address` varchar(45) DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `login_otps`
--

INSERT INTO `login_otps` (`id`, `user_id`, `otp_hash`, `attempts`, `used`, `ip_address`, `expires_at`, `created_at`) VALUES
(47, 5, '$2y$12$5319t2YCk6C872I6NswYO.bh7g9/0aZzhxIVZ5ZHCMyEAnvZV15em', 0, 1, '::1', '2026-11-04 21:49:52', '2026-11-04 21:39:52'),
(48, 5, '$2y$12$KiZa9mF86ireQhPJQa6IfOIfTwciT0.fR4dg1NA9tHx1VRoOk/1yq', 0, 1, '::1', '2026-11-04 21:52:12', '2026-11-04 21:42:13'),
(49, 5, '$2y$12$1Lgf.P8XQLlgUXtWas3i7.s9qhWXLvmxU3QA09Tmqd8NvqaBwSfq6', 0, 1, '::1', '2026-11-04 21:52:17', '2026-11-04 21:42:18'),
(50, 5, '$2y$12$pg9.a3ecXuPsCoDG0YpLl.zYMf7BCosg9GAwgMohoKJwzkb.BR5VW', 0, 1, '::1', '2026-11-04 21:53:18', '2026-11-04 21:43:18'),
(51, 2, '$2y$12$vP5f5YxkhO95rmpN2py5ZuAXx2PHyrS9Gk/2nL7XmYYU35N0EJBkm', 0, 1, '::1', '2026-11-04 22:01:39', '2026-11-04 21:51:40'),
(53, 1, '$2y$10$KrV6pdB3d9EDBguPw1fmhuxSoTJ//QCEK4KGVyUpzmPkRJF370WrC', 0, 1, '::1', '2026-11-05 00:00:22', '2026-11-04 23:50:22'),
(54, 5, '$2y$10$.onIxXjS4dUbWjPbMTicpeO2/ovYC3pxE0BOWRcUrKG/Xvit90RAK', 0, 1, '::1', '2026-11-05 00:01:53', '2026-11-04 23:51:53'),
(55, 1, '$2y$10$WysgexDCOHwTsXYvXaCdi..IYVvAnyHUu.E7ZylmZG0PX/Y1lhGay', 0, 1, '::1', '2026-12-10 15:34:38', '2026-12-10 15:24:38'),
(57, 7, '$2y$10$HvYj0yE3tt0iEd2l027IrOSSSG19wpH.VHiyDGiSzykymlyZKCmfS', 0, 1, '::1', '2026-12-10 15:51:25', '2026-12-10 15:41:25'),
(58, 1, '$2y$10$Xw.CMQe1rBHxzMmxIoWfMe9ju9RmJVAxa8twe26/e3yk6m.fTEYJS', 0, 1, '::1', '2026-12-10 19:27:19', '2026-12-10 19:17:19'),
(59, 15, '$2y$10$y9RzCaFWR39yJ8unDjTe/OMmOppZyILjxjgBb8GzcgfGvbmSfhmkm', 0, 1, '::1', '2026-12-10 19:29:15', '2026-12-10 19:19:15'),
(60, 7, '$2y$10$XF/.fT1aNbUXCCawscTsMewKpE.A00vbZsd9J0AzjgLkLQ.RTYOEe', 0, 1, '::1', '2026-12-10 19:31:21', '2026-12-10 19:21:21'),
(61, 1, '$2y$12$mJymf3HL7juPDt6J38PMbepDwarx8C9.OlOXStaZtYT3rpKPRdeli', 0, 1, '::1', '2026-12-11 12:12:38', '2026-12-11 12:02:38'),
(62, 15, '$2y$12$eNiXflg30uIhXkZd7wwxsegk/jf2NE17Jxyt/Qhv8BCyCPssrOHUu', 0, 1, '::1', '2026-12-11 18:19:12', '2026-12-11 18:09:12'),
(63, 15, '$2y$12$ZPx6gsJcrQ88IOT7yrbkN.Yo.mn5/vA9VIICUe6BTaZE6yPB7FMeW', 0, 1, '::1', '2026-12-11 18:19:38', '2026-12-11 18:09:38'),
(64, 1, '$2y$12$5JNmLaRcVV4V0a/1uT2EDe8L9AGYiAub0Xt.2BJii26SEjs6hddXK', 0, 1, '::1', '2026-12-11 18:35:46', '2026-12-11 18:25:47'),
(65, 1, '$2y$12$M8qET4n5qcqSxehVf/hnlOLQCwhPYvX41PIU6hxosM2CYqlyVHVSu', 0, 1, '::1', '2026-12-12 10:56:22', '2026-12-12 10:46:23'),
(66, 5, '$2y$12$VbPaPcdapwldFG/eZHbeM..BZtQoCOCfM001w5wG5iG5jmtZTlB6.', 1, 1, '::1', '2026-12-12 11:44:56', '2026-12-12 11:34:57'),
(67, 15, '$2y$12$wZQvqvOWde5U5i23E3o4AufSglchQLCwmfNoQlxN64kWcf.YAVDH2', 0, 1, '::1', '2026-12-12 11:54:32', '2026-12-12 11:44:32'),
(68, 1, '$2y$12$TBGQYOXs96EREQN55IiQduu7DQsZZHlG9xryuswY22OZkVCUCPcty', 0, 1, '::1', '2026-12-14 17:40:45', '2026-12-14 17:30:46'),
(69, 1, '$2y$12$IzDrQ0gblx7OZy/uFX.u0.wIQB3fmj/S.leHE4iQK/k4Zy.et1KZq', 0, 1, '::1', '2026-12-14 18:23:42', '2026-12-14 18:13:42'),
(70, 3, '$2y$12$rjmTIZwI/sVcvCYS1rV20eABc5C.ZKfTux88.B9zJLDwa.A05Orhu', 0, 1, '::1', '2026-12-14 18:25:17', '2026-12-14 18:15:17'),
(71, 7, '$2y$12$viUP8bdwHI0pTX7f.CCn3.rSrpBD9Abs78NHvLOTp9cSBcCzQzB3K', 0, 1, '::1', '2026-12-14 18:27:32', '2026-12-14 18:17:32'),
(72, 1, '$2y$12$wQAlOxOwdQpM77tSCyC2kuZ.GvrqN8Q4MFdZknthGwXSeehpaFswy', 0, 1, '::1', '2026-12-23 15:16:07', '2026-12-23 15:06:08'),
(73, 1, '$2y$10$u5nrcxgT5SW6avk6ljxW2.7bA3Hp7cxmM5hisw9iAFQHBbr8SDl/a', 0, 1, '::1', '2026-12-25 14:23:05', '2026-12-25 14:13:06'),
(74, 3, '$2y$10$G9tMXblsXG8.TrwGTr9sKOq9A7J.m6RZ.W9wztAubUV/Yhwdtx0na', 0, 1, '::1', '2026-12-25 14:35:53', '2026-12-25 14:25:53'),
(75, 7, '$2y$10$C6OMkJgxHX14DzYFuBl56OoAN2/l9GNWQdCiHpnwNHs4hLLWkMVdy', 0, 1, '::1', '2026-12-25 14:36:43', '2026-12-25 14:26:43'),
(76, 42, '$2y$10$O6dMDn0tqNBIBmAkIZgLKOeqcflioMAP4Onk7ndMzfrIGgwtQN0Vy', 0, 1, '::1', '2026-12-25 14:49:28', '2026-12-25 14:39:28'),
(77, 1, '$2y$10$O8w2WEafLfKgwzsKHY0ep.ewLM1xJaHKDgdYwVBEk/e5NRDZj.zqa', 0, 1, '::1', '2026-12-26 11:00:35', '2026-12-26 10:50:35'),
(78, 1, '$2y$10$jLu.MOpTbwNZ4UTTbsFQK.9FyUPPz/C7WsklpIueWf.ElRC9Q6gG2', 0, 1, '::1', '2026-12-26 18:19:12', '2026-12-26 18:09:12'),
(79, 3, '$2y$10$CETF0TZkdvbiV4bj01j1F.T0.EcoW.0Bpbh55VaX3q2qXcMdTx3AG', 0, 1, '::1', '2026-12-26 18:19:56', '2026-12-26 18:09:56'),
(80, 5, '$2y$10$uknSD9Y2wFOzvAVmAjghzOaA6TJHBWWzlMJPLUICRlXaDwTCOWtSC', 0, 1, '::1', '2026-12-26 18:23:19', '2026-12-26 18:13:19'),
(81, 1, '$2y$10$Mgd4PXZpEWkAS.tGFN/ZSuGfN5QtTtkcK5pYrB4Swqn1zXEKFv9nS', 0, 1, '::1', '2026-12-27 13:04:28', '2026-12-27 12:54:28'),
(82, 3, '$2y$10$5f13V3j33naXyLYcIAS0JOz2RYDI4g4WwCKU2iDqbUldEVjd/dO2S', 0, 1, '::1', '2026-12-27 13:30:15', '2026-12-27 13:20:15'),
(83, 5, '$2y$10$C6swQLc/ZdmNZvBIZ9eIR.IW2gvINA6OSX1jU6nXGrAgkCtdVMMke', 0, 1, '::1', '2026-12-27 13:34:41', '2026-12-27 13:24:41'),
(84, 34, '$2y$10$1SbspDBAPkix6aE5RA58R.UNxjMLTxIf/kk/SPITuSDpMn.ojmNnW', 0, 1, '::1', '2026-12-27 13:53:50', '2026-12-27 13:43:50'),
(85, 1, '$2y$12$jrUnO/jEvEdp9HmohxL0gOha0r3TPY93NHXV5D6cT5QOlnVu/urBK', 0, 1, '152.58.63.247', '2026-12-27 20:12:52', '2026-12-27 19:57:49'),
(86, 1, '$2y$12$Iidjsy/w1nMBHQ7rK9qPeO9WsIW8o69BGMomZUcIvxbeKPOjC3Piu', 0, 1, '152.58.63.247', '2026-12-27 20:14:18', '2026-12-27 19:59:15'),
(87, 1, '$2y$12$iFfX/F2ZvY3FCT.4jOiRUuTasWrvGOO5JINqTosYQ1yl8VgM8sIn6', 0, 1, '152.58.63.247', '2026-12-27 20:18:10', '2026-12-27 20:03:07'),
(88, 1, '$2y$12$IVZZTi2czmDpop4TCUUFWOQ583WobLJSLblz6b8zbv65G7PRhCORO', 0, 1, '152.58.63.247', '2026-12-27 20:18:24', '2026-12-27 20:03:20'),
(89, 1, '$2y$12$osl63yY6YbdRp8MAZiMizeQ1ISL5./IRWUd267xYeYHKDX3CbMMMe', 0, 1, '152.58.63.247', '2026-12-27 20:26:51', '2026-12-27 20:11:48'),
(90, 1, '$2y$12$uHgHkyhBZ1AoIl3QmGhyf.FIooGpoEhf9nVu7teasXH0pRMGKcooy', 0, 1, '152.58.63.247', '2026-12-27 20:30:42', '2026-12-27 20:15:39'),
(91, 1, '$2y$12$RH0axDPAbHo5lYkOsnOFsO.sN56hnv.KxqRC93bvloHR/fsh9.JV6', 0, 1, '152.58.63.247', '2026-12-27 20:36:16', '2026-12-27 20:21:12'),
(92, 1, '$2y$12$nIF02Mof7ObxYXdnytV7gecqxXYllDHeckB0BpBlijH4akmgiDQoO', 0, 1, '152.58.63.247', '2026-12-27 20:42:08', '2026-12-27 20:27:05'),
(93, 1, '$2y$12$aeSP7d6lBpHWSrD1ROgTxegeohYrz0c1h3DH/GIXilyCoIIs5tL8O', 0, 1, '152.58.63.247', '2026-12-27 20:45:10', '2026-12-27 20:30:07'),
(94, 1, '$2y$12$ihQr3SO2CBo0xAZs.SXDue5nIxPmj3CEpPXF4cHCQQA.kpIJqfqbW', 0, 1, '152.58.63.247', '2026-12-27 20:58:49', '2026-12-27 20:43:45'),
(95, 1, '$2y$12$IL1kI1bR3t1c4UzCk58BFuQMrtNldTpPOSHPYkT1xb3OEaJEDiAMq', 0, 1, '152.59.16.13', '2026-12-27 21:20:35', '2026-12-27 21:05:32'),
(96, 1, '$2y$12$qrW5MO9hVP7lpdQXRVGZVOJtr5rvyaxX6xcMRqn0AxXUoIAoqTmKq', 0, 1, '152.59.16.117', '2026-12-27 21:21:55', '2026-12-27 21:06:52'),
(97, 3, '$2y$12$NHBuj2B2Odqbwxd//5sRrODo1JyjxyxZ.ib2fefjgrOT1F2r7XEd6', 0, 1, '152.59.16.117', '2026-12-27 21:23:15', '2026-12-27 21:08:12'),
(98, 5, '$2y$12$rZyo.e3KFZ1nkTBS0ELRQ.Y3J2/U7hPhrKrsXqgx1GTdWJY6RBwIu', 0, 1, '152.59.16.117', '2026-12-27 21:24:09', '2026-12-27 21:09:06'),
(99, 1, '$2y$12$L2Qvnx3ngfJGdBPt2VVlQuu2Bf/9keC/ye/oNARmwwJNJzKtBjRmW', 0, 1, '152.58.61.192', '2026-12-27 21:32:55', '2026-12-27 21:17:52'),
(100, 1, '$2y$12$6rWYPVrdrHdVAVJaW7sS0.QmPHs4pFJvxbFJ78f8oXvEU6Aetieoa', 0, 1, '152.59.17.57', '2026-12-28 10:14:39', '2026-12-28 09:59:35'),
(101, 5, '$2y$12$KApsKXM20081.1zqGdm3ROCAHTTu0G1/dBhQLUGHKnk.MLCVdT5EK', 0, 1, '152.59.33.141', '2026-12-28 10:22:18', '2026-12-28 10:07:14'),
(102, 37, '$2y$12$QeL9njqBkZbXPlR8HD3/WO7nd28n8DYuDxuFDAdejfZ8REGVw5fOK', 0, 1, '152.59.33.46', '2026-12-28 10:27:06', '2026-12-28 10:12:02'),
(103, 1, '$2y$10$rjdRX820n1giBBAS5z9rN.NyMJ9NaHUil/fLQdaoFnPf6Bki.6lB6', 0, 1, '::1', '2026-12-28 11:43:11', '2026-12-28 11:33:11'),
(104, 1, '$2y$10$tYHpkxHROUXc92CZlWfcc.BAemzoFKt8JiAQB6mc2OspnjmrGcQFO', 0, 1, '::1', '2026-12-28 19:10:03', '2026-12-28 19:00:03');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` varchar(500) NOT NULL,
  `link_url` varchar(255) DEFAULT NULL,
  `type` varchar(40) DEFAULT 'info',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `link_url`, `type`, `is_read`, `created_at`) VALUES
(1, 3, 'New quiz available', 'A new quiz is ready: \"python\".', 'http://localhost/quizcraft-final/quiz.php?id=2', 'success', 0, '2026-09-12 15:52:23'),
(2, 3, '🏆 Achievement Unlocked!', 'You earned the \"First Victory\" achievement.', 'http://localhost/quizcraft-final/achievements.php', 'success', 0, '2026-09-12 16:01:41'),
(3, 3, 'Quiz submitted', 'Your result for python is ready.', 'http://localhost/quizcraft-final/result.php?id=1', 'success', 0, '2026-09-12 16:01:41'),
(4, 3, 'New quiz available', 'A new quiz is ready: \"java\".', 'http://localhost/quizcraft-final/quiz.php?id=3', 'success', 0, '2026-09-12 16:05:04'),
(5, 3, '⏳ Payment Request Submitted', 'Your payment of ₹99 for \'Master Vault\' (Ref: QC202609121608084B085) was submitted for Admin verification. You will receive your items once approved.', 'http://localhost/quizcraft-final/shop.php', 'info', 0, '2026-09-12 16:08:10'),
(6, 1, '🪙 New Payment Confirmation Request', 'Student Harsh paid ₹99 for \'Master Vault\' (Ref: QC202609121608084B085). Please review and approve.', 'http://localhost/quizcraft-final/superadmin/payments.php', 'warning', 1, '2026-09-12 16:08:10'),
(7, 3, '🎉 Payment Approved & Unlocked!', 'Your payment of ₹99 for \'Master Vault\' was verified and approved by the Administrator. Your purchase is now available!', 'http://localhost/quizcraft-final/shop.php', 'success', 0, '2026-09-12 16:08:29'),
(8, 3, 'Quiz submitted', 'Your result for java is ready.', 'http://localhost/quizcraft-final/result.php?id=2', 'success', 0, '2026-09-13 11:06:09'),
(9, 3, 'Quiz submitted', 'Your result for Python is ready.', 'http://localhost/quizcraft-final/result.php?id=3', 'success', 0, '2026-09-13 11:16:03'),
(10, 3, 'New quiz available', 'A new quiz is ready: \"iot\".', 'http://localhost/quizcraft-final/quiz.php?id=5', 'success', 0, '2026-09-13 11:29:20'),
(11, 3, '🏆 Achievement Unlocked!', 'You earned the \"Comeback Kid\" achievement.', 'http://localhost/quizcraft-final/achievements.php', 'success', 0, '2026-09-13 11:31:00'),
(12, 3, 'Quiz submitted', 'Your result for iot is ready.', 'http://localhost/quizcraft-final/result.php?id=4', 'success', 0, '2026-09-13 11:31:00'),
(13, 3, '📋 Quiz Answers Released!', 'Your teacher has released the solutions for \"iot\". You can now review your answers and explanations.', 'http://localhost/quizcraft-final/result.php?id=4', 'success', 0, '2026-09-13 11:32:06'),
(14, 3, '📋 Quiz Answers Released!', 'Your teacher has released the solutions for \"Python\". You can now review your answers and explanations.', 'http://localhost/quizcraft-final/result.php?id=3', 'success', 0, '2026-09-13 11:32:55'),
(15, 3, '📋 Quiz Answers Released!', 'Your teacher has released the solutions for \"java\". You can now review your answers and explanations.', 'http://localhost/quizcraft-final/result.php?id=2', 'success', 0, '2026-09-13 11:32:56'),
(16, 3, '📋 Quiz Answers Released!', 'Your teacher has released the solutions for \"python\". You can now review your answers and explanations.', 'http://localhost/quizcraft-final/result.php?id=1', 'success', 0, '2026-09-13 11:33:00'),
(17, 3, 'Learning task assigned', 'LEarn and submit', 'http://localhost/quizcraft-final/learning/index.php', 'info', 0, '2026-09-13 11:36:07'),
(18, 3, 'New quiz available', 'A new quiz is ready: \"Pyton\".', 'http://localhost/quizcraft-final/quiz.php?id=6', 'success', 0, '2026-09-13 11:39:57'),
(19, 3, '🏆 Achievement Unlocked!', 'You earned the \"Consistency Award\" achievement.', 'http://localhost/quizcraft-final/achievements.php', 'success', 0, '2026-09-13 15:08:29'),
(20, 3, '🏆 Achievement Unlocked!', 'You earned the \"Perfect Accuracy\" achievement.', 'http://localhost/quizcraft-final/achievements.php', 'success', 0, '2026-09-13 15:08:29'),
(21, 3, '🏆 Achievement Unlocked!', 'You earned the \"Speed Solver\" achievement.', 'http://localhost/quizcraft-final/achievements.php', 'success', 0, '2026-09-13 15:08:29'),
(22, 3, 'Quiz submitted', 'Your result for Pyton is ready.', 'http://localhost/quizcraft-final/result.php?id=5', 'success', 0, '2026-09-13 15:08:29'),
(23, 3, '📋 Quiz Answers Released!', 'Your teacher has released the solutions for \"Pyton\". You can now review your answers and explanations.', 'http://localhost/quizcraft-final/result.php?id=5', 'success', 0, '2026-09-13 15:08:53'),
(24, 3, 'New quiz available', 'A new quiz is ready: \"CHASM\".', 'http://localhost/quizcraft-final/quiz.php?id=7', 'success', 0, '2026-09-13 15:34:55'),
(25, 5, '📦 Teaching Rights & Content Transferred', 'Teacher Naitik Gohel has permanently left QuizCraft and transferred 4 quizzes, question items, announcements, and grading review privileges to your account.', 'http://localhost/quizcraft-final/teacher/quizzes.php', 'info', 0, '2026-10-08 22:23:12'),
(26, 1, 'ℹ️ Faculty Account Closed', 'Faculty member Naitik Gohel has completed exit handover. All assets (4 quizzes) have been reassigned to Harsh.', 'http://localhost/quizcraft-final/superadmin/audit_log.php', 'warning', 1, '2026-10-08 22:23:12'),
(27, 2, '🎉 Faculty Rights Restored & Account Reactivated', 'Administrator has restored your faculty account and teaching rights. All quizzes (4), announcements, and assets have been returned to your dashboard.', 'http://localhost/quizcraft-final/teacher/quizzes.php', 'success', 1, '2026-10-09 10:54:25'),
(28, 5, 'ℹ️ Faculty Handover Rolled Back', 'The teaching rights and course assets previously handed over from Naitik Gohel have been returned to their reactivated account by Administrator.', 'http://localhost/quizcraft-final/teacher/quizzes.php', 'info', 0, '2026-10-09 10:54:25'),
(29, 6, 'Account approved', 'Your QuizCraft account was approved. You can log in now.', 'http://localhost/quizcraft-final/login.php', 'success', 0, '2026-10-09 11:31:39'),
(30, 7, 'Account approved', 'Your QuizCraft account was approved. You can log in now.', 'http://localhost/quizcraft-final/login.php', 'success', 1, '2026-10-09 11:44:45'),
(31, 9, '🏆 Achievement Unlocked!', 'You earned the \"First Victory\" achievement.', 'http://localhost/quizcraft-final/achievements.php', 'success', 0, '2026-10-11 16:51:16'),
(32, 9, 'Quiz submitted', 'Your result for SecExam 20Q 451d143d is ready.', 'http://localhost/quizcraft-final/result.php?id=6', 'success', 0, '2026-10-11 16:51:16'),
(33, 7, '🏆 Achievement Unlocked!', 'You earned the \"First Victory\" achievement.', 'http://localhost/quizcraft-final/achievements.php', 'success', 1, '2026-10-29 18:35:51'),
(34, 7, 'Quiz submitted', 'Your result for DisabledExam 451d143d is ready.', 'http://localhost/quizcraft-final/result.php?id=7', 'success', 1, '2026-10-29 18:35:51'),
(35, 7, 'Quiz submitted', 'Your result for CHASM is ready.', 'http://localhost/quizcraft-final/result.php?id=8', 'success', 1, '2026-10-29 18:36:23'),
(36, 7, '🏆 Achievement Unlocked!', 'You earned the \"Comeback Kid\" achievement.', 'http://localhost/quizcraft-final/achievements.php', 'success', 1, '2026-10-29 18:40:02'),
(37, 7, 'Quiz submitted', 'Your result for CHASM is ready.', 'http://localhost/quizcraft-final/result.php?id=9', 'success', 1, '2026-10-29 18:40:02'),
(38, 11, '🏆 Achievement Unlocked!', 'You earned the \"First Victory\" achievement.', 'http://localhost/quizcraft-final/achievements.php', 'success', 1, '2026-10-30 13:41:04'),
(39, 11, 'Quiz submitted', 'Your result for DisabledExam 451d143d is ready.', 'http://localhost/quizcraft-final/result.php?id=10', 'success', 1, '2026-10-30 13:41:04'),
(40, 7, 'New quiz available', 'A new quiz is ready: \"Java\".', 'http://localhost/quizcraft-final/quiz.php?id=10', 'success', 1, '2026-10-30 13:43:13'),
(41, 11, 'Quiz submitted', 'Your result for Java is ready.', 'http://localhost/quizcraft-final/result.php?id=11', 'success', 1, '2026-10-30 13:46:49'),
(42, 11, '📋 Quiz Answers Released!', 'Your teacher has released the solutions for \"Java\". You can now review your answers and explanations.', 'http://localhost/quizcraft-final/result.php?id=11', 'success', 1, '2026-10-30 13:47:08'),
(43, 2, '⏳ Payment Request Submitted', 'Your payment of ₹99 for \'Master Vault\' (Ref: QC20261030150737E96B2) was submitted for Admin verification. You will receive your items once approved.', 'http://localhost/quizcraft-final/shop.php', 'info', 1, '2026-10-30 15:07:38'),
(44, 1, '🪙 New Payment Confirmation Request', 'Student Naitik Gohel paid ₹99 for \'Master Vault\' (Ref: QC20261030150737E96B2). Please review and approve.', 'http://localhost/quizcraft-final/superadmin/payments.php', 'warning', 1, '2026-10-30 15:07:38'),
(45, 2, '🪙 New Payment Confirmation Request', 'Student Naitik Gohel paid ₹99 for \'Master Vault\' (Ref: QC20261030150737E96B2). Please review and approve.', 'http://localhost/quizcraft-final/superadmin/payments.php', 'warning', 1, '2026-10-30 15:07:38'),
(46, 2, '🎉 Payment Approved & Unlocked!', 'Your payment of ₹99 for \'Master Vault\' was verified and approved by the Administrator. Your purchase is now available!', 'http://localhost/quizcraft-final/shop.php', 'success', 1, '2026-10-30 15:08:01'),
(47, 11, '⏳ Payment Request Submitted', 'Your payment of ₹25 for \'Emerald Code Exterminator\' (Ref: QC202610301510455632E) was submitted for Admin verification. You will receive your items once approved.', 'http://localhost/quizcraft-final/shop.php', 'info', 1, '2026-10-30 15:10:48'),
(48, 1, '🪙 New Payment Confirmation Request', 'Student Aaryan paid ₹25 for \'Emerald Code Exterminator\' (Ref: QC202610301510455632E). Please review and approve.', 'http://localhost/quizcraft-final/superadmin/payments.php', 'warning', 1, '2026-10-30 15:10:48'),
(49, 2, '🪙 New Payment Confirmation Request', 'Student Aaryan paid ₹25 for \'Emerald Code Exterminator\' (Ref: QC202610301510455632E). Please review and approve.', 'http://localhost/quizcraft-final/superadmin/payments.php', 'warning', 1, '2026-10-30 15:10:48'),
(50, 11, '🎉 Payment Approved & Unlocked!', 'Your payment of ₹25 for \'Emerald Code Exterminator\' was verified and approved by the Administrator. Your purchase is now available!', 'http://localhost/quizcraft-final/shop.php', 'success', 1, '2026-10-30 15:11:14'),
(51, 11, '⏳ Payment Request Submitted', 'Your payment of ₹99 for \'Master Vault\' (Ref: QC20261030152100D9435) was submitted for Admin verification. You will receive your items once approved.', 'http://localhost/quizcraft-final/shop.php', 'info', 1, '2026-10-30 15:21:04'),
(52, 1, '🪙 New Payment Confirmation Request', 'Student Aaryan paid ₹99 for \'Master Vault\' (Ref: QC20261030152100D9435). Please review and approve.', 'http://localhost/quizcraft-final/superadmin/payments.php', 'warning', 1, '2026-10-30 15:21:04'),
(53, 2, '🪙 New Payment Confirmation Request', 'Student Aaryan paid ₹99 for \'Master Vault\' (Ref: QC20261030152100D9435). Please review and approve.', 'http://localhost/quizcraft-final/superadmin/payments.php', 'warning', 1, '2026-10-30 15:21:04'),
(54, 11, '🎉 Payment Approved & Unlocked!', 'Your payment of ₹99 for \'Master Vault\' was verified and approved by the Administrator. Your purchase is now available!', 'http://localhost/quizcraft-final/shop.php', 'success', 1, '2026-10-30 15:21:15'),
(55, 3, 'New quiz available', 'A new quiz is ready: \"Software Testing\".', 'http://localhost/quizcraft-final/quiz.php?id=11', 'success', 0, '2026-10-30 15:24:23'),
(56, 7, 'New quiz available', 'A new quiz is ready: \"Software Testing\".', 'http://localhost/quizcraft-final/quiz.php?id=11', 'success', 1, '2026-10-30 15:24:23'),
(57, 11, 'New quiz available', 'A new quiz is ready: \"Software Testing\".', 'http://localhost/quizcraft-final/quiz.php?id=11', 'success', 1, '2026-10-30 15:24:23'),
(58, 11, 'Quiz submitted', 'Your result for Software Testing is ready.', 'http://localhost/quizcraft-final/result.php?id=12', 'success', 1, '2026-10-30 15:25:20'),
(59, 11, '📋 Quiz Answers Released!', 'Your teacher has released the solutions for \"Software Testing\". You can now review your answers and explanations.', 'http://localhost/quizcraft-final/result.php?id=12', 'success', 1, '2026-10-30 15:25:41'),
(60, 11, '📋 Quiz Answers Released!', 'Your teacher has released the solutions for \"Software Testing\". You can now review your answers and explanations.', 'http://localhost/quizcraft-final/result.php?id=12', 'success', 1, '2026-10-30 15:34:42'),
(61, 1, 'Student needs help', 'A student asked for help with a learning topic.', 'http://localhost/quizcraft-final/learning/index.php?tab=doubts', 'info', 1, '2026-11-04 21:54:51'),
(62, 5, 'Your teacher replied', 'Open your question to read the reply.', 'http://localhost/quizcraft-final/learning/index.php?tab=doubts', 'info', 0, '2026-11-04 21:55:58'),
(63, 5, '🏆 Achievement Unlocked!', 'You earned the \"First Victory\" achievement.', 'http://localhost/quizcraft-final/achievements.php', 'success', 0, '2026-11-04 23:52:15'),
(64, 5, 'Quiz submitted', 'Your result for Software Testing is ready.', 'http://localhost/quizcraft-final/result.php?id=13', 'success', 0, '2026-11-04 23:52:15'),
(65, 13, 'Student needs help', 'A student asked for help with a learning topic.', 'http://localhost/quizcraft-final/learning/index.php?tab=doubts', 'info', 0, '2026-12-10 15:47:40'),
(66, 7, 'New quiz available', 'A new quiz is ready: \"ai and ml\".', 'http://localhost/quizcraft-final/quiz.php?id=12', 'success', 1, '2026-12-10 15:57:36'),
(67, 3, 'Semester Coordinator Swapped', 'Your semester coordinator role has been swapped with Aaryan (now Sem 1).', 'http://localhost/quizcraft-final/teacher/index.php', 'info', 0, '2026-12-11 18:40:33'),
(68, 15, 'Semester Coordinator Swapped', 'Your semester coordinator role has been swapped with Harsh (now All).', 'http://localhost/quizcraft-final/teacher/index.php', 'info', 0, '2026-12-11 18:40:33'),
(69, 1, '⏳ Payment Request Submitted', 'Your payment of ₹1 for \'1-Day Unlimited AI Pass\' (Ref: QC2026121118495637755) was submitted for Admin verification. You will receive your items once approved.', 'http://localhost/quizcraft-final/shop.php', 'info', 1, '2026-12-11 18:49:59'),
(70, 1, '🪙 New Payment Confirmation Request', 'Student Naitik paid ₹1 for \'1-Day Unlimited AI Pass\' (Ref: QC2026121118495637755). Please review and approve.', 'http://localhost/quizcraft-final/superadmin/payments.php', 'warning', 1, '2026-12-11 18:49:59'),
(71, 2, '🪙 New Payment Confirmation Request', 'Student Naitik paid ₹1 for \'1-Day Unlimited AI Pass\' (Ref: QC2026121118495637755). Please review and approve.', 'http://localhost/quizcraft-final/superadmin/payments.php', 'warning', 0, '2026-12-11 18:49:59'),
(72, 1, '🎉 Payment Approved & Unlocked!', 'Your payment of ₹1 for \'1-Day Unlimited AI Pass\' was verified and approved by the Administrator. Your purchase is now available!', 'http://localhost/quizcraft-final/shop.php', 'success', 1, '2026-12-11 18:50:15'),
(73, 5, 'Quiz submitted', 'Your result for Software Testing is ready.', 'http://localhost/quizcraft-final/result.php?id=26', 'success', 0, '2026-12-12 11:35:37'),
(74, 5, '🏆 Achievement Unlocked!', 'You earned the \"Revision Master\" achievement.', '/quizcraft-final/achievements.php', 'success', 0, '2026-12-12 11:35:59'),
(75, 5, 'Quiz submitted', 'Your result for Software Testing is ready.', '/quizcraft-final/result.php?id=27', 'success', 0, '2026-12-12 11:35:59'),
(76, 5, 'Quiz submitted', 'Your result for Software Testing is ready.', 'http://localhost/quizcraft-final/result.php?id=28', 'success', 0, '2026-12-12 11:36:38'),
(77, 5, '🏆 Achievement Unlocked!', 'You earned the \"Consistency Award\" achievement.', '/quizcraft-final/achievements.php', 'success', 0, '2026-12-12 11:41:29'),
(78, 5, 'Quiz submitted', 'Your result for Software Testing is ready.', '/quizcraft-final/result.php?id=29', 'success', 0, '2026-12-12 11:41:29'),
(79, 5, 'Quiz submitted', 'Your result for Software Testing is ready.', '/quizcraft-final/result.php?id=30', 'success', 0, '2026-12-12 11:41:49'),
(80, 5, 'Quiz submitted', 'Your result for Software Testing is ready.', '/quizcraft-final/result.php?id=31', 'success', 0, '2026-12-12 11:42:58'),
(81, 5, 'Quiz submitted', 'Your result for Software Testing is ready.', 'http://localhost/quizcraft-final/result.php?id=32', 'success', 0, '2026-12-12 11:43:29'),
(82, 7, 'New quiz available', 'A new quiz is ready: \"Genaral Konowldege\".', 'http://localhost/quizcraft-final/quiz.php?id=20', 'success', 1, '2026-12-12 11:48:28'),
(83, 7, 'New quiz available', 'A new quiz is ready: \"Genaral Konowldege\".', 'http://localhost/quizcraft-final/quiz.php?id=20', 'success', 1, '2026-12-12 11:51:21'),
(84, 5, 'Quiz submitted', 'Your result for Genaral Konowldege is ready.', 'http://localhost/quizcraft-final/result.php?id=33', 'success', 0, '2026-12-12 11:53:06'),
(85, 5, '📋 Quiz Answers Released!', 'Your teacher has released the solutions for \"Genaral Konowldege\". You can now review your answers and explanations.', 'http://localhost/quizcraft-final/result.php?id=33', 'success', 0, '2026-12-12 11:54:36'),
(86, 5, 'Quiz submitted', 'Your result for Genaral Konowldege is ready.', 'http://localhost/quizcraft-final/result.php?id=34', 'success', 0, '2026-12-12 11:58:26'),
(87, 5, '🏆 Achievement Unlocked!', 'You earned the \"Comeback Kid\" achievement.', 'http://localhost/quizcraft-final/achievements.php', 'success', 0, '2026-12-12 12:01:54'),
(88, 5, 'Quiz submitted', 'Your result for C Programming Basics is ready.', 'http://localhost/quizcraft-final/result.php?id=35', 'success', 0, '2026-12-12 12:01:54'),
(89, 5, 'Tournament Joined', 'You registered for \"Winter Coding Championship 2026\". Get ready for knockout rounds!', 'http://localhost/quizcraft-final/tournaments.php?id=1', 'tournament', 0, '2026-12-12 12:04:25'),
(90, 39, 'Tournament match ready!', 'Your Round 1 match is ready in \"Winter Coding Championship 2026\". Play now!', 'http://localhost/quizcraft-final/tournaments.php?id=1', 'tournament', 0, '2026-12-12 12:04:55'),
(91, 5, 'Tournament match ready!', 'Your Round 1 match is ready in \"Winter Coding Championship 2026\". Play now!', 'http://localhost/quizcraft-final/tournaments.php?id=1', 'tournament', 0, '2026-12-12 12:04:55'),
(92, 36, 'Tournament match ready!', 'Your Round 1 match is ready in \"Winter Coding Championship 2026\". Play now!', 'http://localhost/quizcraft-final/tournaments.php?id=1', 'tournament', 0, '2026-12-12 12:04:55'),
(93, 37, 'Tournament match ready!', 'Your Round 1 match is ready in \"Winter Coding Championship 2026\". Play now!', 'http://localhost/quizcraft-final/tournaments.php?id=1', 'tournament', 0, '2026-12-12 12:04:55'),
(94, 5, 'Tournament match ready!', 'Your Round 2 match is ready in \"Winter Coding Championship 2026\". Play now!', 'http://localhost/quizcraft-final/tournaments.php?id=1', 'tournament', 0, '2026-12-12 12:06:31'),
(95, 36, 'Tournament match ready!', 'Your Round 2 match is ready in \"Winter Coding Championship 2026\". Play now!', 'http://localhost/quizcraft-final/tournaments.php?id=1', 'tournament', 0, '2026-12-12 12:06:31'),
(96, 5, 'New certificate', 'Your certificate is ready: Winter Coding Championship 2026', 'http://localhost/quizcraft-final/certificate.php?code=TCH-2026-0B287C68', 'certificate', 0, '2026-12-12 12:06:56'),
(97, 5, 'Tournament Completed!', '🏆 Congratulations! You won \"Winter Coding Championship 2026\"! +200 XP & Victory Certificate awarded!', 'http://localhost/quizcraft-final/tournaments.php?id=1', 'tournament', 0, '2026-12-12 12:06:56'),
(98, 36, 'New certificate', 'Your certificate is ready: Winter Coding Championship 2026', 'http://localhost/quizcraft-final/certificate.php?code=TPR-2026-6326AD52', 'certificate', 0, '2026-12-12 12:07:02'),
(99, 36, 'Tournament Completed!', 'Tournament \"Winter Coding Championship 2026\" has concluded. +50 XP & Certificate awarded!', 'http://localhost/quizcraft-final/tournaments.php?id=1', 'tournament', 0, '2026-12-12 12:07:02'),
(100, 37, 'New certificate', 'Your certificate is ready: Winter Coding Championship 2026', 'http://localhost/quizcraft-final/certificate.php?code=TPR-2026-30022CDE', 'certificate', 0, '2026-12-12 12:07:08'),
(101, 37, 'Tournament Completed!', 'Tournament \"Winter Coding Championship 2026\" has concluded. +50 XP & Certificate awarded!', 'http://localhost/quizcraft-final/tournaments.php?id=1', 'tournament', 0, '2026-12-12 12:07:08'),
(102, 39, 'New certificate', 'Your certificate is ready: Winter Coding Championship 2026', 'http://localhost/quizcraft-final/certificate.php?code=TPR-2026-7CC3945D', 'certificate', 0, '2026-12-12 12:07:13'),
(103, 39, 'Tournament Completed!', 'Tournament \"Winter Coding Championship 2026\" has concluded. +50 XP & Certificate awarded!', 'http://localhost/quizcraft-final/tournaments.php?id=1', 'tournament', 0, '2026-12-12 12:07:13'),
(104, 7, 'Tournament Joined', 'You registered for \"SPRING\". Get ready for knockout rounds!', 'http://localhost/quizcraft-final/tournaments.php?id=4', 'tournament', 0, '2026-12-25 14:36:03'),
(105, 42, 'Tournament Joined', 'You registered for \"SPRING\". Get ready for knockout rounds!', 'http://localhost/quizcraft-final/tournaments.php?id=4', 'tournament', 0, '2026-12-25 14:40:01'),
(106, 7, 'Tournament match ready!', 'Your Round 1 match is ready in \"SPRING\". Play now!', 'http://localhost/quizcraft-final/tournaments.php?id=4', 'tournament', 0, '2026-12-25 14:40:01'),
(107, 42, 'Tournament match ready!', 'Your Round 1 match is ready in \"SPRING\". Play now!', 'http://localhost/quizcraft-final/tournaments.php?id=4', 'tournament', 0, '2026-12-25 14:40:01'),
(108, 7, 'Tournament Match Concluded', 'You won your Round 1 tournament match in \"SPRING\"!', 'http://localhost/quizcraft-final/tournaments.php?id=4', 'tournament', 0, '2026-12-25 14:40:45'),
(109, 42, 'Tournament Match Concluded', 'Your Round 1 tournament match has concluded.', 'http://localhost/quizcraft-final/tournaments.php?id=4', 'tournament', 0, '2026-12-25 14:40:45'),
(110, 39, 'Graduation Completed', 'Congratulations! You have completed Semester 6 (New Academic Year 2027-28).', 'http://localhost/quizcraft-final/student/index.php', 'success', 0, '2026-12-26 11:13:22'),
(111, 36, 'Promoted to Semester 6', 'You have been moved to Semester 6 (New Academic Year 2027-28).', 'http://localhost/quizcraft-final/student/index.php', 'success', 0, '2026-12-26 11:13:22'),
(112, 37, 'Promoted to Semester 6', 'You have been moved to Semester 6 (New Academic Year 2027-28).', 'http://localhost/quizcraft-final/student/index.php', 'success', 0, '2026-12-26 11:13:22'),
(113, 34, 'Promoted to Semester 4', 'You have been moved to Semester 4 (New Academic Year 2027-28).', 'http://localhost/quizcraft-final/student/index.php', 'success', 0, '2026-12-26 11:13:22'),
(114, 35, 'Promoted to Semester 4', 'You have been moved to Semester 4 (New Academic Year 2027-28).', 'http://localhost/quizcraft-final/student/index.php', 'success', 0, '2026-12-26 11:13:22'),
(115, 5, 'Promoted to Semester 3', 'You have been moved to Semester 3 (New Academic Year 2027-28).', 'http://localhost/quizcraft-final/student/index.php', 'success', 0, '2026-12-26 11:13:22'),
(116, 7, 'Promoted to Semester 3', 'You have been moved to Semester 3 (New Academic Year 2027-28).', 'http://localhost/quizcraft-final/student/index.php', 'success', 0, '2026-12-26 11:13:22'),
(117, 42, 'Promoted to Semester 3', 'You have been moved to Semester 3 (New Academic Year 2027-28).', 'http://localhost/quizcraft-final/student/index.php', 'success', 0, '2026-12-26 11:13:22'),
(118, 41, 'Promoted to Semester 2', 'You have been moved to Semester 2 (New Academic Year 2027-28).', 'http://localhost/quizcraft-final/student/index.php', 'success', 0, '2026-12-26 11:13:22'),
(119, 33, 'Subject assignment approved', 'Your semester/subject assignment request has been approved.', 'http://localhost/quizcraft-final/teacher/assignments.php', 'success', 0, '2026-12-26 18:20:39'),
(120, 3, 'Subject assignment approved', 'Your semester/subject assignment request has been approved.', 'http://localhost/quizcraft-final/teacher/assignments.php', 'success', 0, '2026-12-27 13:22:49'),
(121, 5, 'New quiz available', 'A new quiz is ready: \"Software Testing\".', 'http://localhost/quizcraft-final/quiz.php?id=19', 'success', 0, '2026-12-27 13:36:20'),
(122, 7, 'New quiz available', 'A new quiz is ready: \"Software Testing\".', 'http://localhost/quizcraft-final/quiz.php?id=19', 'success', 0, '2026-12-27 13:36:20'),
(123, 34, 'New quiz available', 'A new quiz is ready: \"Software Testing\".', 'http://localhost/quizcraft-final/quiz.php?id=19', 'success', 0, '2026-12-27 13:36:20'),
(124, 35, 'New quiz available', 'A new quiz is ready: \"Software Testing\".', 'http://localhost/quizcraft-final/quiz.php?id=19', 'success', 0, '2026-12-27 13:36:20'),
(125, 34, 'New battle challenge', 'Harsh challenged you on \"Software Testing\".', 'http://localhost/quizcraft-final/take_quiz_battle.php?battle_id=3', 'battle', 0, '2026-12-27 13:41:44'),
(126, 5, 'Battle accepted!', 'Aarav Shah accepted your battle challenge on \"Software Testing\". Starting battle now!', 'http://localhost/quizcraft-final/take_quiz_battle.php?battle_id=3', 'battle', 0, '2026-12-27 13:44:24'),
(127, 5, 'Battle Result', 'You won the quiz battle!', 'http://localhost/quizcraft-final/take_quiz_battle.php?battle_id=3', 'battle', 0, '2026-12-27 13:45:05'),
(128, 34, 'Battle Result', 'You lost the quiz battle.', 'http://localhost/quizcraft-final/take_quiz_battle.php?battle_id=3', 'battle', 0, '2026-12-27 13:45:05'),
(129, 5, 'New certificate', 'Your certificate is ready: Software Testing', 'http://localhost/quizcraft-final/certificate.php?code=BTL-2026-210116AA', 'certificate', 0, '2026-12-27 13:45:09'),
(130, 34, 'New battle challenge', 'Harsh challenged you on \"Software Testing\".', 'http://localhost/quizcraft-final/take_quiz_battle.php?battle_id=4', 'battle', 0, '2026-12-27 13:47:58'),
(131, 5, 'Battle accepted!', 'Aarav Shah accepted your battle challenge on \"Software Testing\". Starting battle now!', 'http://localhost/quizcraft-final/take_quiz_battle.php?battle_id=4', 'battle', 0, '2026-12-27 13:48:07'),
(132, 5, 'Battle Result', 'You lost the quiz battle.', 'http://localhost/quizcraft-final/take_quiz_battle.php?battle_id=4', 'battle', 0, '2026-12-27 13:48:43'),
(133, 34, 'Battle Result', 'You won the quiz battle!', 'http://localhost/quizcraft-final/take_quiz_battle.php?battle_id=4', 'battle', 0, '2026-12-27 13:48:43'),
(134, 34, 'New certificate', 'Your certificate is ready: Software Testing', 'http://localhost/quizcraft-final/certificate.php?code=BTL-2026-FA74B32E', 'certificate', 0, '2026-12-27 13:48:48'),
(135, 5, 'Quiz submitted', 'Your result for Software Testing is ready.', 'http://localhost/quizcraft-final/result.php?id=36', 'success', 0, '2026-12-27 14:04:44'),
(136, 5, 'Quiz submitted', 'Your result for Software Testing is ready.', 'http://localhost/quizcraft-final/result.php?id=37', 'success', 0, '2026-12-27 14:14:55'),
(137, 34, 'Quiz submitted', 'Your result for Software Testing is ready.', 'http://localhost/quizcraft-final/result.php?id=38', 'success', 0, '2026-12-27 14:56:13'),
(138, 34, 'Quiz submitted', 'Your result for Software Testing is ready.', 'http://localhost/quizcraft-final/result.php?id=39', 'success', 0, '2026-12-27 14:57:18'),
(139, 34, 'New battle challenge', 'Harsh challenged you on \"Software Testing\".', 'http://localhost/quizcraft-final/take_quiz_battle.php?battle_id=5', 'battle', 0, '2026-12-27 15:04:12'),
(140, 5, 'Battle accepted!', 'Aarav Shah accepted your battle challenge on \"Software Testing\". Starting battle now!', 'http://localhost/quizcraft-final/take_quiz_battle.php?battle_id=5', 'battle', 0, '2026-12-27 15:04:25'),
(141, 5, 'Battle Result', 'You lost the quiz battle.', '/quizcraft-final/take_quiz_battle.php?battle_id=5', 'battle', 0, '2026-12-27 15:05:01'),
(142, 34, 'Battle Result', 'You won the quiz battle!', '/quizcraft-final/take_quiz_battle.php?battle_id=5', 'battle', 0, '2026-12-27 15:05:01'),
(143, 34, 'New certificate', 'Your certificate is ready: Software Testing', '/quizcraft-final/certificate.php?code=BTL-2026-937F3288', 'certificate', 0, '2026-12-27 15:05:07'),
(144, 1, 'Pending Registrations Waiting', '3 new registration requests (2 students, 1 faculty) are awaiting approval.', 'superadmin/registrations.php', 'warning', 0, '2026-12-27 10:42:00'),
(145, 1, 'Pending Payment Verifications', '3 UPI payment requests are queued for verification in Payments.', 'superadmin/payments.php', 'info', 0, '2026-12-27 11:12:00'),
(146, 1, 'Detention Recommendations', '2 student detention/repeat recommendations need admin review.', 'superadmin/semester_shuffle.php', 'warning', 0, '2026-12-26 16:05:00'),
(147, 44, 'Academic Session 2027-28 Ready', 'Draft calendar 2027-28 has been created for future scheduling.', 'superadmin/academic_sessions.php', 'info', 0, '2026-12-27 10:05:00'),
(148, 30, 'Exam Security Alert', 'Flagged proctoring events awaiting review in PHP 8 & MySQLi Exam.', 'superadmin/exam_security_events.php', 'warning', 0, '2026-12-26 18:30:00'),
(149, 59, 'Upcoming Final Exam', 'Cyber Security Final Exam (Jan 2027) opens on 18 Jan 2027.', 'quizzes.php', 'info', 0, '2026-12-26 10:05:00'),
(150, 60, 'Tournament Registration Confirmed', 'You are registered for Annual Inter-Dept Cup 2027!', 'tournaments.php', 'success', 0, '2026-12-24 14:05:00'),
(151, 65, '🏆 Monsoon Code Cup 2025 Champion', 'Congratulations! You won Monsoon Code Cup 2025. Certificate archived.', 'certificates.php', 'success', 1, '2025-09-12 12:01:00'),
(152, 63, 'Graduation Archive Complete', 'Your 2025 Diploma Graduation Report PDF is permanently archived.', 'profile.php', 'success', 1, '2025-06-30 23:56:00'),
(153, 64, 'Graduation Archive Complete', 'Your 2025 Diploma Graduation Report PDF is permanently archived.', 'profile.php', 'success', 1, '2025-06-30 23:56:00'),
(154, 47, 'Payment Submitted', 'Your UPI payment for Master Vault (₹99) is pending admin approval.', 'shop.php', 'info', 0, '2026-12-26 18:12:00'),
(155, 61, 'Payment Submitted', 'Your UPI payment for 30-Day AI Pass (₹149) is pending approval.', 'shop.php', 'info', 0, '2026-12-27 09:27:00'),
(156, 58, 'Payment Submitted', 'Your UPI payment for Golden Scholar Frame (₹59) is pending approval.', 'shop.php', 'info', 0, '2026-12-27 11:12:00'),
(157, 68, 'Quiz Access Temporarily Blocked', 'Your quiz access is blocked due to repeated exam security warnings.', 'profile.php', 'warning', 0, '2026-12-21 10:16:00'),
(158, 57, 'Eligible for Sem 5 Promotion', 'Great work! You meet the 40% pass criteria for Sem 5.', 'profile.php', 'success', 0, '2026-12-20 12:15:00');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `attempts` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_requests`
--

CREATE TABLE `payment_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `college_id` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `item_type` enum('coins','ai_subscription','avatar','frame','badge') NOT NULL,
  `item_id` int(11) DEFAULT NULL,
  `item_title` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` varchar(50) NOT NULL DEFAULT 'UPI',
  `transaction_ref` varchar(100) NOT NULL,
  `receipt_image` varchar(255) DEFAULT NULL,
  `metadata` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `popup_seen` tinyint(1) NOT NULL DEFAULT 0,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payment_requests`
--

INSERT INTO `payment_requests` (`id`, `user_id`, `college_id`, `department_id`, `item_type`, `item_id`, `item_title`, `amount`, `payment_method`, `transaction_ref`, `receipt_image`, `metadata`, `status`, `admin_notes`, `popup_seen`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(1, 3, NULL, NULL, 'coins', NULL, 'Master Vault', 99.00, 'UPI', 'QC202609121608084B085', NULL, '{\"package_key\":\"pack_1200\",\"coins\":1200,\"days\":0}', 'approved', 'Payment verified & approved', 1, 1, '2026-09-12 16:08:29', '2026-09-12 16:08:10'),
(2, 2, NULL, NULL, 'coins', NULL, 'Master Vault', 99.00, 'UPI', 'QC20261030150737E96B2', NULL, '{\"package_key\":\"pack_1200\",\"coins\":1200,\"days\":0}', 'approved', 'Payment verified & approved', 1, 2, '2026-10-30 15:08:01', '2026-10-30 15:07:38'),
(3, 11, NULL, NULL, 'badge', 1, 'Emerald Code Exterminator', 25.00, 'UPI', 'QC202610301510455632E', NULL, '{\"shop_item_id\":1,\"item_type\":\"badge\",\"item_value\":\"emerald\"}', 'approved', 'Payment verified & approved', 1, 2, '2026-10-30 15:11:14', '2026-10-30 15:10:48'),
(4, 11, NULL, NULL, 'coins', NULL, 'Master Vault', 99.00, 'UPI', 'QC20261030152100D9435', NULL, '{\"package_key\":\"pack_1200\",\"coins\":1200,\"days\":0}', 'approved', 'Payment verified & approved', 1, 2, '2026-10-30 15:21:15', '2026-10-30 15:21:04'),
(5, 1, NULL, NULL, 'ai_subscription', NULL, '1-Day Unlimited AI Pass', 1.00, 'UPI', 'QC2026121118495637755', NULL, '{\"package_key\":\"pass_1day\",\"coins\":0,\"days\":1}', 'approved', 'Payment verified & approved', 1, 1, '2026-12-11 18:50:15', '2026-12-11 18:49:59'),
(6, 59, 1, 1, 'ai_subscription', NULL, '30-Day Pro AI Tutor Pass', 149.00, 'UPI', 'QC20250914102200AA01', NULL, '{\"seeded\":true}', 'approved', 'Verified UPI UTR.', 1, 1, '2025-09-14 10:47:00', '2025-09-14 10:22:00'),
(7, 65, 1, 1, 'coins', NULL, 'Scholar Coin Bundle (2500)', 199.00, 'UPI', 'QC20251103151000AA02', NULL, '{\"seeded\":true}', 'approved', 'Verified.', 1, 1, '2025-11-03 15:35:00', '2025-11-03 15:10:00'),
(8, 63, 1, 1, 'badge', 9, 'Alumni Heritage Crest', 49.00, 'UPI', 'QC20250626114000AA03', NULL, '{\"seeded\":true}', 'approved', 'Alumni badge unlocked.', 1, 1, '2025-06-26 12:05:00', '2025-06-26 11:40:00'),
(9, 54, 1, 3, 'frame', 10, 'Neon Matrix Frame', 40.00, 'UPI', 'QC20260412093000AA04', NULL, '{\"seeded\":true}', 'approved', 'Approved.', 1, 1, '2026-04-12 09:55:00', '2026-04-12 09:30:00'),
(10, 52, 1, 2, 'coins', NULL, 'Starter Vault (500)', 49.00, 'UPI', 'QC20261015140500AA05', NULL, '{\"seeded\":true}', 'rejected', 'Invalid UPI reference number — please resubmit.', 1, 1, '2026-10-15 14:30:00', '2026-10-15 14:05:00'),
(11, 68, 1, 2, 'ai_subscription', NULL, '7-Day AI Pass', 39.00, 'UPI', 'QC20261128172000AA06', NULL, '{\"seeded\":true}', 'rejected', 'Duplicate receipt screenshot detected.', 1, 1, '2026-11-28 17:45:00', '2026-11-28 17:20:00'),
(12, 47, 1, 1, 'coins', NULL, 'Master Vault (1200)', 99.00, 'UPI', 'QC20261226181000P001', NULL, '{\"seeded\":true}', 'pending', NULL, 0, NULL, NULL, '2026-12-26 18:10:00'),
(13, 61, 1, 3, 'ai_subscription', NULL, '30-Day Pro AI Tutor Pass', 149.00, 'UPI', 'QC20261227092500P002', NULL, '{\"seeded\":true}', 'pending', NULL, 0, NULL, NULL, '2026-12-27 09:25:00'),
(14, 58, 1, 4, 'frame', 7, 'Golden Scholar Frame', 59.00, 'UPI', 'QC20261227111000P003', NULL, '{\"seeded\":true}', 'pending', NULL, 0, NULL, NULL, '2026-12-27 11:10:00');

-- --------------------------------------------------------

--
-- Table structure for table `pending_registrations`
--

CREATE TABLE `pending_registrations` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `mobile_number` varchar(20) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `google_subject` varchar(255) DEFAULT NULL,
  `requested_class` varchar(60) DEFAULT NULL,
  `allocated_class` varchar(60) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `course_id` int(11) DEFAULT NULL,
  `semester_id` int(11) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `college_id` int(11) DEFAULT NULL,
  `role_id` int(11) DEFAULT 3,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `admin_note` varchar(255) DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pending_registrations`
--

INSERT INTO `pending_registrations` (`id`, `name`, `email`, `mobile_number`, `dob`, `password`, `google_subject`, `requested_class`, `allocated_class`, `bio`, `profile_photo`, `course_id`, `semester_id`, `address`, `college_id`, `role_id`, `status`, `admin_note`, `rejection_reason`, `created_at`, `reviewed_at`, `reviewed_by`, `department_id`) VALUES
(1, 'Harsh', 'joshiharsh1974@gmail.com', '1234567889', '2026-09-23', '$2y$10$lfN6XiJ7JqLV5SV5SGEbHuizAXVdufy3VLprplRofaf66Q5URlGnm', NULL, NULL, NULL, '0', 'uploads/photos/beba09d15a6491740b9eab1e0c1763cb7c616b3e.png', NULL, NULL, 'Porbandar', 1, 3, 'approved', NULL, NULL, '2026-09-12 15:23:52', '2026-09-12 15:35:15', 2, 1),
(2, 'Naitik Gohel', 'naitikgohel2009@gmail.com', '1234567889', '2026-08-30', '$2y$10$4Dt3alNmvPVKv2wi1imod.xFekNjescefnRVDBGoFSTBksIKoWW1a', NULL, NULL, NULL, '0', 'uploads/photos/44778f548b656daf3e1b6dd6e719f702b29736f8.png', NULL, NULL, 'avb', 1, 2, 'approved', NULL, NULL, '2026-09-12 15:24:50', '2026-09-12 15:32:29', 1, 1),
(3, 'Harsh', 'harsh.joshi1911@gmail.com', '1212232334', '2026-10-07', '$2y$10$iCYC0jJEAB4n0C2ZOEp6reL1e9a393M3I1FA2WlT3CqB/uXYrseZW', NULL, NULL, NULL, '0', NULL, NULL, NULL, '', 1, 2, 'approved', NULL, NULL, '2026-10-08 22:19:49', '2026-10-08 22:20:00', 1, 2),
(5, 'Bibek', 'bibekchavda@gmail.com', '1212232334', '2026-10-08', '$2y$10$RAD7m4Rd.41yUXwjzPsBvOneOJ.alXo6mheabxmccI8P/fVFqEQd2', NULL, NULL, 'Sem 1', '0', NULL, NULL, NULL, '', 1, 3, 'approved', '', NULL, '2026-10-09 11:44:22', '2026-10-09 11:44:45', 1, 1),
(7, 'Aaryan', 'abab200903@gmail.com', '7861036233', '2009-05-04', '$2y$10$PWPF0hZgvDgghSfGn76T0eHxOxWYSTaJAEDYPWubTshYncHr1vtu2', NULL, NULL, NULL, '0', NULL, NULL, NULL, 'Porbandar', 1, 3, 'approved', NULL, NULL, '2026-10-30 15:58:30', '2026-10-30 16:04:51', 3, 2),
(9, 'Aaryan', 'aryanbharkhada06@gmail.com', '9316165420', '2026-12-08', '$2y$10$wCLPlnXYXQjDP31ZgkIrK.OPNgyhRJlhg14wT0L2WlythNUtnfpye', NULL, NULL, 'Sem 1', '', NULL, NULL, NULL, '', 1, 2, 'approved', NULL, NULL, '2026-12-10 19:17:07', '2026-12-10 19:17:58', 1, 2),
(12, 'Kavan Pandya', 'kavan.pending@quizcraft.test', '9898888001', '2009-02-11', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'Sem 1', NULL, 'New Computer Engg student awaiting approval.', NULL, 1, 1, 'Porbandar', 1, 3, 'pending', NULL, NULL, '2026-12-26 15:20:00', NULL, NULL, 1),
(13, 'Drashti Gohel', 'drashti.pending@quizcraft.test', '9898888002', '2008-11-04', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'Sem 2', NULL, 'Transfer student joining IT department.', NULL, 3, 2, 'Veraval', 1, 3, 'pending', NULL, NULL, '2026-12-27 09:05:00', NULL, NULL, 3),
(14, 'Prof. Mihir Doshi', 'mihir.pending@quizcraft.test', '9825999001', '1988-06-18', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'All', NULL, 'Visiting lecturer for Cyber Security.', NULL, 1, 5, 'Rajkot', 1, 2, 'pending', NULL, NULL, '2026-12-27 10:40:00', NULL, NULL, 1),
(15, 'Fake User Demo', 'invalid.reg@quizcraft.test', '9000000000', '2009-01-01', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'Sem 1', NULL, 'Incomplete enrollment details.', NULL, 2, 1, 'Unknown', 1, 3, 'rejected', NULL, 'Enrollment number could not be verified with college records.', '2026-12-18 11:00:00', '2026-12-18 14:15:00', 1, 2);

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL COMMENT 'e.g., manage_users',
  `description` varchar(255) DEFAULT NULL,
  `module` varchar(100) NOT NULL COMMENT 'e.g., Users'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `name`, `description`, `module`) VALUES
(1, 'manage_users', 'Create, edit, and delete users.', 'Users'),
(2, 'manage_roles', 'Create, edit, and delete roles and their permissions.', 'Roles'),
(3, 'manage_quizzes', 'Create, edit, and delete any quiz.', 'Quizzes'),
(4, 'manage_questions', 'Create, edit, and delete any question.', 'Questions'),
(5, 'manage_categories', 'Manage quiz categories.', 'Categories'),
(6, 'manage_classes', 'Manage classes and sections.', 'Classes'),
(7, 'manage_colleges', 'Manage colleges.', 'Colleges'),
(8, 'manage_departments', 'Manage departments.', 'Departments'),
(9, 'view_reports', 'View all system-wide reports and analytics.', 'Reports'),
(10, 'view_audit_log', 'View the system audit log.', 'System'),
(11, 'create_own_quiz', 'Faculty can create quizzes for their department.', 'Quizzes'),
(12, 'view_department_results', 'View results for students within the same department.', 'Results'),
(13, 'view_college_reports', 'View reports for a specific college.', 'Reports'),
(14, 'attempt_quiz', 'Students can attempt quizzes.', 'Quizzes'),
(15, 'view_own_results', 'Students can view their own results.', 'Results'),
(16, 'view_dashboard', 'Access the admin/principal dashboard.', 'System'),
(17, 'view_results', 'View quiz results within accessible scope.', 'Results'),
(18, 'manage_certificates', 'View and manage certificates.', 'Certificates'),
(19, 'manage_battles', 'Manage quiz battles.', 'Battles'),
(20, 'manage_tournaments', 'Manage tournaments.', 'Tournaments'),
(21, 'view_feedback', 'View user feedback.', 'System'),
(22, 'view_pending_registrations', 'View and approve pending student registrations.', 'Users'),
(23, 'view_student_performance', 'View student performance analytics.', 'Reports'),
(24, 'view_student_weak_spots', 'View student weak spots analytics.', 'Reports'),
(25, 'assign_college_roles', 'Assign college-level roles (not Super Admin).', 'Users'),
(26, 'manage_college_profile', 'View and edit own college profile.', 'Colleges'),
(27, 'view_leaderboard', 'View college/department leaderboard.', 'Reports'),
(28, 'manage_academic', 'Manage academic structure', 'Academic'),
(29, 'manage_timetable', 'Manage timetable', 'Academic'),
(30, 'manage_announcements', 'Manage announcements', 'System'),
(31, 'manage_sessions', 'View/terminate sessions', 'System'),
(32, 'approve_users', 'Approve user registrations', 'Users');

-- --------------------------------------------------------

--
-- Table structure for table `practice_sessions`
--

CREATE TABLE `practice_sessions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `practice_day` date NOT NULL,
  `kind` enum('online','offline') NOT NULL DEFAULT 'online',
  `state` enum('active','completed','expired') NOT NULL DEFAULT 'active',
  `pool_json` longtext NOT NULL,
  `answers_json` longtext NOT NULL,
  `current_question` int(11) DEFAULT NULL,
  `difficulty` int(11) NOT NULL DEFAULT 1,
  `question_limit` int(11) NOT NULL,
  `score` int(11) NOT NULL DEFAULT 0,
  `total` int(11) NOT NULL DEFAULT 0,
  `deadline` datetime NOT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `practice_sessions`
--

INSERT INTO `practice_sessions` (`id`, `user_id`, `category_id`, `practice_day`, `kind`, `state`, `pool_json`, `answers_json`, `current_question`, `difficulty`, `question_limit`, `score`, `total`, `deadline`, `completed_at`, `created_at`) VALUES
(1, 59, 6, '2026-12-20', 'online', 'completed', '[105,106,107,108,109]', '{\"done\":5}', 5, 2, 5, 5, 5, '2026-12-20 23:59:00', '2026-12-20 14:20:00', '2026-12-20 10:00:00'),
(2, 60, 7, '2026-12-21', 'online', 'completed', '[105,106,107,108,109]', '{\"done\":4}', 4, 2, 5, 4, 5, '2026-12-21 23:59:00', '2026-12-21 15:10:00', '2026-12-21 10:00:00'),
(3, 47, 6, '2026-12-22', 'offline', 'completed', '[105,106,107,108,109]', '{\"done\":4}', 4, 2, 5, 4, 5, '2026-12-22 23:59:00', '2026-12-22 18:00:00', '2026-12-22 10:00:00'),
(4, 54, 6, '2026-12-23', 'online', 'completed', '[105,106,107,108,109]', '{\"done\":5}', 5, 2, 5, 5, 5, '2026-12-23 23:59:00', '2026-12-23 11:30:00', '2026-12-23 10:00:00'),
(5, 57, 7, '2026-12-24', 'offline', 'completed', '[105,106,107,108,109]', '{\"done\":4}', 4, 2, 5, 4, 5, '2026-12-24 23:59:00', '2026-12-24 16:40:00', '2026-12-24 10:00:00'),
(6, 63, 6, '2025-05-10', 'online', 'completed', '[105,106,107,108,109]', '{\"done\":5}', 5, 2, 5, 5, 5, '2025-05-10 23:59:00', '2025-05-10 10:15:00', '2025-05-10 10:00:00'),
(7, 65, 7, '2026-04-04', 'online', 'completed', '[105,106,107,108,109]', '{\"done\":5}', 5, 2, 5, 5, 5, '2026-04-04 23:59:00', '2026-04-04 12:45:00', '2026-04-04 10:00:00'),
(8, 55, 8, '2026-12-18', 'offline', 'completed', '[105,106,107,108,109]', '{\"done\":3}', 3, 2, 5, 3, 5, '2026-12-18 23:59:00', '2026-12-18 19:00:00', '2026-12-18 10:00:00'),
(9, 48, 8, '2026-12-19', 'online', 'expired', '[105,106,107,108,109]', '{\"done\":1}', 1, 2, 5, 1, 5, '2026-12-19 23:59:00', NULL, '2026-12-19 10:00:00'),
(10, 50, 8, '2026-12-21', 'offline', 'expired', '[105,106,107,108,109]', '{\"done\":2}', 2, 2, 5, 2, 5, '2026-12-21 23:59:00', NULL, '2026-12-21 10:00:00'),
(11, 49, 6, '2026-12-27', 'online', 'active', '[105,106,107,108,109]', '{\"done\":2}', 2, 2, 5, 2, 5, '2026-12-27 23:59:00', NULL, '2026-12-27 10:00:00'),
(12, 61, 6, '2026-12-27', 'online', 'active', '[105,106,107,108,109]', '{\"done\":3}', 3, 2, 5, 3, 5, '2026-12-27 23:59:00', NULL, '2026-12-27 10:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `privacy_requests`
--

CREATE TABLE `privacy_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `kind` enum('export','deletion') NOT NULL,
  `reason` varchar(1000) NOT NULL,
  `state` enum('requested','reviewed','completed','declined') NOT NULL DEFAULT 'requested',
  `note` varchar(1000) DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `privacy_requests`
--

INSERT INTO `privacy_requests` (`id`, `user_id`, `kind`, `reason`, `state`, `note`, `reviewed_by`, `created_at`, `updated_at`) VALUES
(1, 5, 'export', 'For Better', 'requested', NULL, NULL, '2026-11-04 21:50:26', '2026-11-04 21:50:26'),
(2, 63, 'export', 'Need full academic & quiz transcript PDF for employer onboarding.', 'completed', 'Exported and emailed verified archive.', 1, '2025-07-10 11:00:00', '2025-07-11 09:30:00'),
(3, 65, 'export', 'Alumni archive request for higher studies application.', 'completed', 'Graduation PDF generated.', 1, '2026-07-02 10:15:00', '2026-07-02 14:40:00'),
(4, 54, 'export', 'Personal backup of quiz history.', 'reviewed', 'Queued for monthly PDF export.', 1, '2026-12-20 15:00:00', '2026-12-21 10:00:00'),
(5, 68, 'deletion', 'Delete my exam malpractice warning logs.', 'declined', 'Disciplinary audit logs cannot be deleted under policy.', 1, '2026-12-22 12:00:00', '2026-12-22 15:30:00');

-- --------------------------------------------------------

--
-- Table structure for table `promotion_rules`
--

CREATE TABLE `promotion_rules` (
  `id` int(11) NOT NULL DEFAULT 1,
  `auto_promotion_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `require_admin_approval` tinyint(1) NOT NULL DEFAULT 0,
  `min_pass_percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `allow_teacher_manual_promotion` tinyint(1) NOT NULL DEFAULT 1,
  `allow_teacher_detention_recommend` tinyint(1) NOT NULL DEFAULT 1,
  `allow_teacher_repromotion` tinyint(1) NOT NULL DEFAULT 0,
  `auto_graduate_final_semester` tinyint(1) NOT NULL DEFAULT 1,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `promotion_rules`
--

INSERT INTO `promotion_rules` (`id`, `auto_promotion_enabled`, `require_admin_approval`, `min_pass_percentage`, `allow_teacher_manual_promotion`, `allow_teacher_detention_recommend`, `allow_teacher_repromotion`, `auto_graduate_final_semester`, `updated_by`, `updated_at`) VALUES
(1, 1, 0, 40.00, 1, 1, 0, 1, 1, '2026-12-27 10:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `questions`
--

CREATE TABLE `questions` (
  `id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `option_a` varchar(255) NOT NULL,
  `option_b` varchar(255) NOT NULL,
  `option_c` varchar(255) NOT NULL,
  `option_d` varchar(255) NOT NULL,
  `correct_option` enum('A','B','C','D') NOT NULL,
  `explanation` text DEFAULT NULL,
  `marks` int(11) NOT NULL DEFAULT 10,
  `negative_marks` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `questions`
--

INSERT INTO `questions` (`id`, `quiz_id`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `explanation`, `marks`, `negative_marks`) VALUES
(1, 2, 'Which of the following statements about Python\'s default mutable arguments is true?', 'The default value is evaluated only once when the function is defined.', 'The default value is re-evaluated each time the function is called.', 'Mutable defaults are automatically copied for each call.', 'Python raises a TypeError if a mutable object is used as a default.', 'A', 'Default values are evaluated at function definition time, so a mutable default like a list retains changes across calls.', 4, 1),
(2, 2, 'What will be the output of the following code?\n\n```python\nimport itertools\nresult = list(itertools.islice((x*x for x in range(10)), 3, 6))\nprint(result)\n```', '[9, 16, 25]', '[4, 9, 16]', '[16, 25, 36]', '[25, 36, 49]', 'C', 'islice starts at index 3 (0‑based) and stops before 6, yielding squares of 3, 4, and 5: 9, 16, 25? Actually squares: 3^2=9, 4^2=16, 5^2=25. Wait index 3 corresponds to x=3, so result is [9,16,25]. The correct option is the first one. Correction: the correct answer is option 0.', 4, 1),
(3, 2, 'Which of the following will correctly create a dictionary that maps each character in the string \"abc\" to its ASCII value?', '{c: ord(c) for c in \"abc\"}', '{c: ord(c) for c in [\'a\', \'b\', \'c\']}', 'dict(zip(\'abc\', map(ord, \'abc\')))', 'All of the above', 'D', 'All three snippets produce {\'a\': 97, \'b\': 98, \'c\': 99}.', 4, 1),
(4, 2, 'In Python\'s asyncio library, which method is used to schedule a coroutine to run as soon as possible on the event loop?', 'loop.run_until_complete()', 'asyncio.create_task()', 'loop.call_soon()', 'asyncio.gather()', 'B', 'asyncio.create_task() wraps a coroutine in a Task and schedules it for execution on the running event loop.', 4, 1),
(5, 2, 'Consider the following code:\n\n```python\nclass A:\n    def __init__(self):\n        self.val = 1\n    def __add__(self, other):\n        return self.val + other.val\n\nclass B(A):\n    def __init__(self):\n        super().__init__()\n        self.val = 2\n\nx = A()\ny = B()\nprint(x + y)\n```', '1', '2', '3', 'TypeError', 'C', 'A.__add__ adds the \'val\' attributes of both objects: 1 + 2 = 3.', 4, 1),
(6, 3, 'Which of the following statements about the \'final\' keyword in Java is true?', 'A final variable can be reassigned after its initial assignment.', 'A final method can be overridden in a subclass.', 'A final class cannot be subclassed.', 'A final parameter can be modified within the method body.', 'C', 'A class declared as final cannot be extended, preventing inheritance.', 1, 0),
(7, 3, 'What will be the output of the following code snippet?\n\nint[] arr = {1, 2, 3, 4};\nSystem.out.println(arr[2]);', '2', '3', '4', 'Compilation error', 'B', 'Array indices start at 0, so arr[2] refers to the third element, which is 3.', 1, 0),
(8, 3, 'Which access modifier allows a class member to be accessed from any other class in the same package and also from subclasses in different packages?', 'private', 'default (package‑private)', 'protected', 'public', 'C', 'The protected modifier provides package access and also allows access from subclasses outside the package.', 1, 0),
(9, 3, 'What is the result of the expression \"Hello\" + 5 + 3 in Java?', '\"Hello8\"', '\"Hello53\"', '\"Hello35\"', 'Compilation error', 'B', 'String concatenation is evaluated left‑to‑right, so \"Hello\" + 5 yields \"Hello5\", then + 3 yields \"Hello53\".', 1, 0),
(10, 3, 'Which of the following correctly creates an immutable List containing the elements \"A\", \"B\", and \"C\" in Java 9 or later?', 'List<String> list = List.of(\"A\", \"B\", \"C\");', 'List<String> list = Arrays.asList(\"A\", \"B\", \"C\");', 'List<String> list = new ArrayList<>(Arrays.asList(\"A\", \"B\", \"C\"));', 'List<String> list = Collections.unmodifiableList(Arrays.asList(\"A\", \"B\", \"C\"));', 'A', 'List.of creates an immutable list directly; the other options produce mutable lists or require extra steps.', 1, 0),
(11, 4, 'Which of the following is the correct way to print \"Hello, World!\" in Python?', 'print(\"Hello, World!\")', 'echo \"Hello, World!\"', 'Console.WriteLine(\"Hello, World!\")', 'printf(\"Hello, World!\")', 'A', 'Python uses the print() function to output text.', 2, 1),
(12, 4, 'What is the correct file extension for a Python script?', '.py', '.txt', '.java', '.exe', 'A', 'Python source files typically end with .py.', 2, 1),
(13, 4, 'Which of these data types is mutable in Python?', 'list', 'tuple', 'string', 'int', 'A', 'Lists can be modified after creation, unlike tuples, strings, and integers.', 2, 1),
(14, 4, 'How do you start a comment in Python?', '# This is a comment', '// This is a comment', '/* This is a comment */', '<!-- This is a comment -->', 'A', 'Python uses the hash symbol (#) for single-line comments.', 2, 1),
(15, 4, 'What will be the output of the following code?\n\nx = 5\nx += 3\nprint(x)', '8', '5', '3', 'Error', 'A', 'The += operator adds 3 to x, resulting in 8.', 2, 1),
(16, 5, 'In a typical PLC scan cycle, which of the following statements best describes the relationship between the scan time and deterministic real‑time control requirements?', 'The scan time must be constant and shorter than the smallest control loop period to guarantee deterministic behavior.', 'The scan time can vary, but the PLC guarantees that input sampling occurs at the start of each scan regardless of execution time.', 'A variable scan time is acceptable as long as the PLC inserts a wait state to align the end of the cycle with a fixed period.', 'Deterministic control is achieved by prioritizing output updates over input processing within the scan.', 'A', 'Deterministic control requires a fixed, known scan time that is shorter than the fastest loop period; otherwise timing jitter can violate real‑time constraints.', 1, 0),
(17, 5, 'Which property distinguishes the RRT* algorithm from the basic Rapidly‑exploring Random Tree (RRT) in robot path planning?', 'RRT* guarantees asymptotic optimality of the path cost as the number of samples approaches infinity.', 'RRT* expands the tree using a deterministic grid rather than random sampling.', 'RRT* eliminates the need for collision checking by using probabilistic safety margins.', 'RRT* can only be applied to holonomic robots, whereas RRT works for non‑holonomic systems.', 'A', 'RRT* improves upon RRT by rewiring the tree to achieve asymptotic optimality, meaning the solution converges to the optimal path with enough samples.', 1, 0),
(18, 5, 'In a distributed automation system employing the Raft consensus algorithm, which of the following events triggers a leader election?', 'A follower does not receive a heartbeat from the current leader within its election timeout.', 'A candidate receives a majority of AppendEntries RPC responses.', 'A leader receives a client request that cannot be appended to its log.', 'A follower detects a log entry with a higher term than its own.', 'A', 'Raft initiates a new election when a follower\'s election timeout expires without receiving a heartbeat, prompting it to become a candidate.', 1, 0),
(19, 5, 'When verifying a model‑based design of a safety‑critical controller using Linear Temporal Logic (LTL), which of the following specifications expresses that \"the emergency stop signal is eventually asserted after a fault is detected\"?', 'G ( fault_detected → F emergency_stop )', 'F ( fault_detected ∧ X emergency_stop )', 'G ( emergency_stop → F fault_detected )', 'X ( fault_detected → G emergency_stop )', 'A', 'The LTL formula G ( fault_detected → F emergency_stop ) states that globally, whenever a fault is detected, it is eventually followed by an emergency stop.', 1, 0),
(20, 5, 'In OPC UA\'s security model, which layer is primarily responsible for ensuring message integrity and confidentiality during communication?', 'Secure Channel', 'Session', 'Subscription', 'Endpoint', 'A', 'The Secure Channel layer establishes encryption and signing, providing confidentiality and integrity for all messages exchanged over it.', 1, 0),
(21, 6, 'In OPC UA\'s security model, which layer is primarily responsible for ensuring message integrity and confidentiality during communication?', 'Secure Channel', 'Session', 'Subscription', 'Endpoint', 'A', 'The Secure Channel layer establishes encryption and signing, providing confidentiality and integrity for all messages exchanged over it.', 1, 0),
(22, 6, 'When verifying a model‑based design of a safety‑critical controller using Linear Temporal Logic (LTL), which of the following specifications expresses that \"the emergency stop signal is eventually asserted after a fault is detected\"?', 'G ( fault_detected → F emergency_stop )', 'F ( fault_detected ∧ X emergency_stop )', 'G ( emergency_stop → F fault_detected )', 'X ( fault_detected → G emergency_stop )', 'A', 'The LTL formula G ( fault_detected → F emergency_stop ) states that globally, whenever a fault is detected, it is eventually followed by an emergency stop.', 1, 0),
(23, 7, 'Which type of CPU cache is typically the smallest and fastest?', 'L1 cache', 'L2 cache', 'L3 cache', 'L4 cache', 'A', 'L1 cache is located closest to the processor core, has the smallest capacity, and operates at the highest speed.', 1, 0),
(24, 7, 'In most modern operating systems, which statement best describes the relationship between a process and a thread?', 'A process can contain multiple threads', 'A thread can contain multiple processes', 'A process and a thread are synonymous', 'A thread is a hardware component', 'A', 'A process provides an execution environment, and it can host one or more threads that share its resources.', 1, 0),
(25, 7, 'Which RAID level provides both striping and parity, allowing for fault tolerance with a minimum of three disks?', 'RAID 0', 'RAID 1', 'RAID 5', 'RAID 10', 'C', 'RAID 5 stripes data across disks and stores parity information, enabling recovery from a single disk failure.', 1, 0),
(26, 7, 'In the Agile software development methodology, which artifact is used to visualize the work items that are to be completed in a sprint?', 'Burn-down chart', 'Gantt chart', 'Product backlog', 'Sprint backlog', 'D', 'The sprint backlog lists the tasks selected from the product backlog for the current sprint.', 1, 0),
(27, 7, 'What is the primary function of a GPU\'s shader core?', 'Execute general-purpose CPU instructions', 'Perform fixed-function rasterization only', 'Process programmable rendering tasks such as vertex and pixel transformations', 'Manage system memory allocation', 'C', 'Shader cores run programmable shaders that handle vertex, geometry, and pixel processing for graphics rendering.', 1, 0),
(28, 8, 'Question 1: What is value of 1 times 2?', '2', '3', '4', '5', 'A', NULL, 4, 1),
(29, 8, 'Question 2: What is value of 2 times 2?', '4', '5', '6', '7', 'A', NULL, 4, 1),
(30, 8, 'Question 3: What is value of 3 times 2?', '6', '7', '8', '9', 'A', NULL, 4, 1),
(31, 8, 'Question 4: What is value of 4 times 2?', '8', '9', '10', '11', 'A', NULL, 4, 1),
(32, 8, 'Question 5: What is value of 5 times 2?', '10', '11', '12', '13', 'A', NULL, 4, 1),
(33, 8, 'Question 6: What is value of 6 times 2?', '12', '13', '14', '15', 'A', NULL, 4, 1),
(34, 8, 'Question 7: What is value of 7 times 2?', '14', '15', '16', '17', 'A', NULL, 4, 1),
(35, 8, 'Question 8: What is value of 8 times 2?', '16', '17', '18', '19', 'A', NULL, 4, 1),
(36, 8, 'Question 9: What is value of 9 times 2?', '18', '19', '20', '21', 'A', NULL, 4, 1),
(37, 8, 'Question 10: What is value of 10 times 2?', '20', '21', '22', '23', 'A', NULL, 4, 1),
(38, 8, 'Question 11: What is value of 11 times 2?', '22', '23', '24', '25', 'A', NULL, 4, 1),
(39, 8, 'Question 12: What is value of 12 times 2?', '24', '25', '26', '27', 'A', NULL, 4, 1),
(40, 8, 'Question 13: What is value of 13 times 2?', '26', '27', '28', '29', 'A', NULL, 4, 1),
(41, 8, 'Question 14: What is value of 14 times 2?', '28', '29', '30', '31', 'A', NULL, 4, 1),
(42, 8, 'Question 15: What is value of 15 times 2?', '30', '31', '32', '33', 'A', NULL, 4, 1),
(43, 8, 'Question 16: What is value of 16 times 2?', '32', '33', '34', '35', 'A', NULL, 4, 1),
(44, 8, 'Question 17: What is value of 17 times 2?', '34', '35', '36', '37', 'A', NULL, 4, 1),
(45, 8, 'Question 18: What is value of 18 times 2?', '36', '37', '38', '39', 'A', NULL, 4, 1),
(46, 8, 'Question 19: What is value of 19 times 2?', '38', '39', '40', '41', 'A', NULL, 4, 1),
(47, 8, 'Question 20: What is value of 20 times 2?', '40', '41', '42', '43', 'A', NULL, 4, 1),
(48, 9, 'Unshuffled Q 1', 'A', 'B', 'C', 'D', 'A', NULL, 4, 0),
(49, 9, 'Unshuffled Q 2', 'A', 'B', 'C', 'D', 'A', NULL, 4, 0),
(50, 9, 'Unshuffled Q 3', 'A', 'B', 'C', 'D', 'A', NULL, 4, 0),
(51, 9, 'Unshuffled Q 4', 'A', 'B', 'C', 'D', 'A', NULL, 4, 0),
(52, 9, 'Unshuffled Q 5', 'A', 'B', 'C', 'D', 'A', NULL, 4, 0),
(53, 10, 'What does the term \'inheritance\' refer to in object-oriented programming?', 'A mechanism where a class can acquire properties and methods of another class', 'A way to hide data from other classes', 'A process of converting data types', 'A technique for handling errors', 'A', 'Inheritance allows a subclass to reuse code from a parent (super) class.', 2, 1),
(54, 10, 'In Java, which keyword is used to inherit from a parent class?', 'extends', 'implements', 'inherits', 'super', 'A', 'The \'extends\' keyword declares that a class inherits from another class.', 2, 1),
(55, 10, 'If class B inherits from class A, which of the following is true?', 'Objects of B have access to public members of A', 'Objects of A have access to private members of B', 'B cannot have its own methods', 'A must be an interface', 'A', 'A subclass inherits the public (and protected) members of its superclass.', 2, 1),
(56, 10, 'What is the term for a class that is inherited from?', 'Superclass (or base class)', 'Subclass (or derived class)', 'Interface', 'Abstract class', 'A', 'The class being inherited from is called the superclass or base class.', 2, 1),
(57, 10, 'Which of the following best describes \'single inheritance\'?', 'A class can inherit from only one parent class', 'A class can inherit from multiple parent classes', 'A class cannot inherit at all', 'A class can inherit from interfaces only', 'A', 'Single inheritance means a class has at most one direct superclass.', 2, 1),
(58, 11, 'In statistical hypothesis testing for software reliability, which method is appropriate to compare failure rates of two versions given censored failure time data?', 'Paired t-test', 'Log-rank test', 'Chi-square test', 'ANOVA', 'B', 'The log-rank test handles right‑censored time‑to‑failure data and compares survival (failure) curves.', 3, 0),
(59, 11, 'In test case prioritization using fault‑exposing potential, which metric combines historical failure frequency and execution cost?', 'Fault‑Detection Rate', 'Cost‑Adjusted Fault Density', 'Expected Fault Detection (EFD)', 'Normalized Test Effectiveness', 'C', 'EFD weights the likelihood of detecting a fault (historical frequency) by the test\'s execution cost.', 3, 0),
(60, 11, 'Regarding mutation testing, which statement about the \"weak mutation\" criterion is FALSE?', 'It requires the mutant to be executed and cause a state change', 'It does not require the mutant\'s output to differ from the original program', 'It can be approximated using selective mutation operators', 'It is stronger than strong mutation', 'D', 'Weak mutation is weaker than strong mutation; it only needs a state change, not an observable output difference.', 3, 0),
(61, 11, 'In model‑based testing, the coverage metric \"transition pair coverage\" ensures which of the following?', 'Every state is visited at least once', 'Every transition is executed at least once', 'Every ordered pair of adjacent transitions is exercised', 'Every possible path of length three is exercised', 'C', 'Transition pair coverage requires each consecutive pair of transitions (i.e., two‑step sequences) to be traversed.', 3, 0),
(62, 11, 'When applying the ISO/IEC 29119 test process, which activity directly follows test planning?', 'Test design', 'Test implementation', 'Test execution', 'Test closure', 'A', 'The standard specifies that after test planning, the next phase is test design.', 3, 0),
(63, 12, 'What is the output of the list comprehension `[x*2 for x in range(3)]`?', '[0, 2, 4]', '[2, 4, 6]', '[0, 1, 2]', '[1, 2, 3]', 'A', 'range(3) yields 0,1,2; each is multiplied by 2, producing [0,2,4].', 1, 0),
(64, 12, 'Which statement correctly opens a file for reading text in Python?', 'open(\'data.txt\', \'r\')', 'open(\'data.txt\', \'w\')', 'open(\'data.txt\', \'a\')', 'open(\'data.txt\', \'rb\')', 'A', '\'r\' mode opens the file for reading as text; other modes write, append, or binary.', 1, 0),
(65, 12, 'What is the result of the expression `\'Hello\' + str(5)`?', '\"Hello5\"', '\"Hello\"', 'TypeError', '\"Hello 5\"', 'A', 'str(5) converts 5 to \"5\"; concatenating with \"Hello\" yields \"Hello5\".', 1, 0),
(66, 12, 'Which of the following is a mutable built-in type in Python?', 'tuple', 'list', 'str', 'frozenset', 'B', 'Lists can be modified after creation, whereas tuples, strings, and frozensets are immutable.', 1, 0),
(67, 12, 'When the `zip` function is given two iterables of different lengths, what does it return?', 'An iterator that stops at the shortest iterable', 'An iterator that pads the shorter iterable with None', 'It raises a ValueError', 'It repeats the shorter iterable to match the longer one', 'A', '`zip` truncates to the length of the shortest input iterable.', 1, 0),
(83, 16, 'Which superglobal holds session variables in PHP?', '$_GET', '$_POST', '$_SESSION', '$_COOKIE', 'C', '$_SESSION stores user session data across requests.', 1, 0),
(84, 16, 'Which function hashes passwords securely in PHP?', 'md5()', 'sha1()', 'password_hash()', 'crypt_simple()', 'C', 'password_hash() uses bcrypt/argon2 with automatic salting.', 1, 0),
(85, 16, 'Which MySQLi method executes a prepared statement?', 'execute()', 'run()', 'query_exec()', 'fetch()', 'A', 'mysqli_stmt::execute() runs a prepared statement.', 1, 0),
(86, 16, 'What does htmlspecialchars() prevent?', 'SQL Injection', 'XSS', 'CSRF', 'Brute Force', 'B', 'It escapes HTML special characters to prevent Cross-Site Scripting (XSS).', 1, 0),
(87, 16, 'Which HTTP status code means Not Found?', '200', '302', '403', '404', 'D', '404 indicates the requested resource was not found.', 1, 0),
(88, 17, 'Which SQL clause filters grouped rows?', 'WHERE', 'HAVING', 'ORDER BY', 'LIMIT', 'B', 'HAVING filters groups created by GROUP BY.', 1, 0),
(89, 17, 'What does ACID stand for in transactions?', 'Atomicity, Consistency, Isolation, Durability', 'Access, Control, Index, Data', 'Atomic, Column, Index, Disk', 'None', 'A', 'ACID guarantees reliable database transactions.', 1, 0),
(90, 17, 'Which normal form removes transitive dependency?', '1NF', '2NF', '3NF', 'BCNF', 'C', 'Third Normal Form (3NF) removes transitive dependencies.', 1, 0),
(91, 17, 'Which key uniquely identifies each row in a table?', 'Foreign Key', 'Primary Key', 'Check Key', 'Index', 'B', 'Primary Key uniquely identifies each record.', 1, 0),
(92, 17, 'Which JOIN returns only matching rows from both tables?', 'LEFT JOIN', 'RIGHT JOIN', 'INNER JOIN', 'CROSS JOIN', 'C', 'INNER JOIN returns rows with matching keys in both tables.', 1, 0),
(93, 18, 'Which operator gives the memory address of a variable in C?', '*', '&', '#', '%', 'B', 'The address-of operator & returns the memory address.', 1, 0),
(94, 18, 'Which loop is guaranteed to execute at least once?', 'for', 'while', 'do-while', 'foreach', 'C', 'do-while checks its condition after the loop body.', 1, 0),
(95, 18, 'What is the size of char in C (in bytes)?', '1', '2', '4', '8', 'A', 'A char is always 1 byte in C.', 1, 0),
(96, 18, 'Which header file is required for printf()?', 'stdlib.h', 'stdio.h', 'string.h', 'math.h', 'B', 'stdio.h declares standard input/output functions.', 1, 0),
(97, 18, 'Array indexing in C starts at:', '-1', '0', '1', '2', 'B', 'C arrays are zero-indexed.', 1, 0),
(98, 19, 'In statistical hypothesis testing for software reliability, which method is appropriate to compare failure rates of two versions given censored failure time data?', 'Paired t-test', 'Log-rank test', 'Chi-square test', 'ANOVA', 'B', 'The log-rank test handles right‑censored time‑to‑failure data and compares survival (failure) curves.', 3, 0),
(99, 19, 'In test case prioritization using fault‑exposing potential, which metric combines historical failure frequency and execution cost?', 'Fault‑Detection Rate', 'Cost‑Adjusted Fault Density', 'Expected Fault Detection (EFD)', 'Normalized Test Effectiveness', 'C', 'EFD weights the likelihood of detecting a fault (historical frequency) by the test\'s execution cost.', 3, 0),
(100, 19, 'Regarding mutation testing, which statement about the \"weak mutation\" criterion is FALSE?', 'It requires the mutant to be executed and cause a state change', 'It does not require the mutant\'s output to differ from the original program', 'It can be approximated using selective mutation operators', 'It is stronger than strong mutation', 'D', 'Weak mutation is weaker than strong mutation; it only needs a state change, not an observable output difference.', 3, 0),
(101, 19, 'In model‑based testing, the coverage metric \"transition pair coverage\" ensures which of the following?', 'Every state is visited at least once', 'Every transition is executed at least once', 'Every ordered pair of adjacent transitions is exercised', 'Every possible path of length three is exercised', 'C', 'Transition pair coverage requires each consecutive pair of transitions (i.e., two‑step sequences) to be traversed.', 3, 0),
(102, 19, 'When applying the ISO/IEC 29119 test process, which activity directly follows test planning?', 'Test design', 'Test implementation', 'Test execution', 'Test closure', 'A', 'The standard specifies that after test planning, the next phase is test design.', 3, 0),
(103, 20, 'Which of the following legal principles was explicitly established by the 1648 Peace of Westphalia?', 'Sovereignty of nation‑states over internal affairs', 'Doctrine of preemptive war', 'Concept of universal human rights', 'Right of secession for colonies', 'A', 'The Peace of Westphalia recognized the territorial sovereignty of states, laying the foundation for modern international law.', 5, 0),
(104, 20, 'In 2022, which country became the first to criminalize the creation and distribution of deep‑fake political videos under its election law?', 'France', 'Germany', 'India', 'Australia', 'A', 'France’s 2022 amendment to its electoral code made it a criminal offense to produce or share manipulated political content intended to deceive voters.', 5, 0),
(105, 21, 'Which operator returns the memory address of a variable in C?', '*', '&', '->', '%', 'B', 'The & (address-of) operator yields a variable\'s memory address.', 5, 0),
(106, 21, 'What is the size of char in standard C?', '1 byte', '2 bytes', '4 bytes', '8 bytes', 'A', 'sizeof(char) is guaranteed by the C standard to be 1 byte.', 5, 0),
(107, 21, 'Which loop executes at least once even if the condition is false?', 'for', 'while', 'do-while', 'goto', 'C', 'do-while evaluates its condition at the end of the iteration.', 5, 0),
(108, 21, 'Which header file declares printf() and scanf()?', 'stdlib.h', 'stdio.h', 'string.h', 'math.h', 'B', 'Standard input/output routines are declared in stdio.h.', 5, 0),
(109, 21, 'Array indexing in C starts from which value?', '1', '-1', '0', 'Depends on OS', 'C', 'C arrays are zero-indexed starting at 0.', 5, 0),
(110, 22, 'Which SQL clause filters grouped aggregate rows?', 'WHERE', 'HAVING', 'ORDER BY', 'LIMIT', 'B', 'HAVING filters groups created by GROUP BY.', 5, 0),
(111, 22, 'Removing partial dependency on a composite primary key achieves which normal form?', '1NF', '2NF', '3NF', 'BCNF', 'B', '2NF removes partial dependencies on part of a candidate key.', 5, 0),
(112, 22, 'Which JOIN returns all rows from the left table and matched rows from the right?', 'INNER JOIN', 'LEFT JOIN', 'CROSS JOIN', 'RIGHT JOIN', 'B', 'LEFT JOIN preserves every row from the left table.', 5, 0),
(113, 22, 'Which constraint guarantees column values are unique and NOT NULL?', 'UNIQUE', 'FOREIGN KEY', 'PRIMARY KEY', 'CHECK', 'C', 'PRIMARY KEY enforces uniqueness and disallows NULL values.', 5, 0),
(114, 22, 'What does ACID stand for in relational databases?', 'Atomicity, Consistency, Isolation, Durability', 'Access, Control, Index, Data', 'Atomic, Copy, Insert, Delete', 'All Columns In Database', 'A', 'ACID defines reliable transaction properties.', 5, 0),
(115, 23, 'What is the SI unit of force?', 'Joule', 'Pascal', 'Newton', 'Watt', 'C', 'Force is measured in Newtons (kg·m/s²).', 5, 0),
(116, 23, 'Condition for coplanar equilibrium of a rigid body is:', 'ΣFx=0 only', 'ΣFy=0 only', 'ΣFx=0, ΣFy=0, ΣM=0', 'ΣM=0 only', 'C', 'All force components and moments must sum to zero.', 5, 0),
(117, 23, 'Limiting friction depends primarily on:', 'Area of contact', 'Normal reaction & surface nature', 'Velocity of body', 'Weight alone', 'B', 'F = μN depends on coefficient of friction and normal reaction.', 5, 0),
(118, 23, 'The point through which the total weight of a body acts is called:', 'Centroid', 'Center of Gravity', 'Shear Center', 'Fulcrum', 'B', 'Center of gravity is the effective point of gravitational force.', 5, 0),
(119, 23, 'A perfect truss satisfies which relation (m=members, j=joints)?', 'm = 2j - 3', 'm = 2j + 3', 'm = j - 3', 'm = 3j - 2', 'A', 'For a statically determinate plane truss, m = 2j - 3.', 5, 0),
(120, 24, 'Which keyword prevents a Java class from being inherited?', 'static', 'final', 'private', 'abstract', 'B', 'A final class cannot be subclassed.', 5, 0),
(121, 24, 'Which collection stores unique elements with no duplicates?', 'ArrayList', 'LinkedList', 'HashSet', 'Vector', 'C', 'HashSet enforces element uniqueness using hash codes.', 5, 0),
(122, 24, 'Which block always executes after try-catch (unless JVM exits)?', 'throw', 'throws', 'finally', 'return', 'C', 'finally runs cleanup code regardless of exceptions.', 5, 0),
(123, 24, 'Method overriding is an example of:', 'Compile-time polymorphism', 'Runtime polymorphism', 'Encapsulation', 'Abstraction only', 'B', 'Overridden methods are resolved dynamically at runtime.', 5, 0),
(124, 24, 'Which interface represents key-value pairs in Java?', 'List', 'Set', 'Map', 'Queue', 'C', 'Map stores unique keys mapped to values.', 5, 0),
(125, 25, 'Which data structure follows LIFO order?', 'Queue', 'Stack', 'Linked List', 'Heap', 'B', 'Stack is Last-In, First-Out.', 5, 0),
(126, 25, 'Average time complexity of Quick Sort is:', 'O(n)', 'O(n log n)', 'O(n²)', 'O(log n)', 'B', 'Quick Sort averages O(n log n) with good pivot selection.', 5, 0),
(127, 25, 'Inorder traversal of a Binary Search Tree produces:', 'Reverse order', 'Random order', 'Sorted ascending order', 'Level order', 'C', 'Left-Root-Right visits BST nodes in sorted order.', 5, 0),
(128, 25, 'Which algorithm finds shortest paths in a graph with non-negative weights?', 'Kruskal', 'Prim', 'Dijkstra', 'DFS', 'C', 'Dijkstra greedily expands the nearest unvisited vertex.', 5, 0),
(129, 25, 'Which data structure is used for Breadth-First Search (BFS)?', 'Stack', 'Queue', 'BST', 'Trie', 'B', 'BFS uses a FIFO queue to explore level by level.', 5, 0),
(130, 26, 'Which scheduling algorithm can cause starvation of long processes?', 'Round Robin', 'FCFS', 'SJF (Preemptive)', 'FIFO', 'C', 'Continuous short jobs can starve longer jobs in SRTF/SJF.', 5, 0),
(131, 26, 'Which condition is NOT one of Coffman\'s four deadlock conditions?', 'Mutual Exclusion', 'Hold and Wait', 'Preemption', 'Circular Wait', 'C', 'No Preemption (not Preemption) is required for deadlock.', 5, 0),
(132, 26, 'Thrashing occurs when the OS spends more time:', 'Executing user code', 'Swapping pages than executing', 'Creating threads', 'Compiling code', 'B', 'Insufficient frames cause excessive page faults (thrashing).', 5, 0),
(133, 26, 'A binary semaphore is primarily used as a:', 'Disk scheduler', 'Mutex lock', 'Page table', 'Compiler flag', 'B', 'Values 0/1 synchronize mutual exclusion access.', 5, 0),
(134, 26, 'Translation Lookaside Buffer (TLB) caches:', 'Disk blocks', 'Page-table translations', 'User passwords', 'CPU registers', 'B', 'TLB speeds up virtual-to-physical address translation.', 5, 0),
(135, 27, 'The principle of surveying is working from:', 'Part to whole', 'Whole to part', 'North to south', 'Low to high', 'B', 'Working whole to part localizes and prevents error accumulation.', 5, 0),
(136, 27, 'Dumpy level is primarily used to measure:', 'Horizontal angles', 'Elevation differences', 'Magnetic bearings', 'Areas directly', 'B', 'It establishes a horizontal line of sight for leveling.', 5, 0),
(137, 27, 'Lines joining points of equal elevation on a map are:', 'Isobars', 'Contours', 'Meridians', 'Chords', 'B', 'Contour lines depict terrain elevation.', 5, 0),
(138, 27, 'Whole Circle Bearing (WCB) ranges from:', '0° to 90°', '0° to 180°', '0° to 360°', '-180° to 180°', 'C', 'WCB is measured clockwise from North through 360°.', 5, 0),
(139, 27, 'Closely spaced contour lines indicate:', 'Flat terrain', 'Steep slope', 'Water body', 'Depression only', 'B', 'Rapid elevation change packs contours closely.', 5, 0),
(140, 28, 'Which HTTP status code indicates a newly created resource?', '200 OK', '201 Created', '204 No Content', '409 Conflict', 'B', 'POST endpoints return 201 when a resource is created.', 5, 0),
(141, 28, 'Which HTTP status code means authentication is required?', '400', '401', '403', '404', 'B', '401 Unauthorized indicates missing or invalid authentication.', 5, 0),
(142, 28, 'Which HTTP method is designed for partial resource updates?', 'POST', 'GET', 'PATCH', 'TRACE', 'C', 'PATCH modifies specified fields of a resource.', 5, 0),
(143, 28, 'Why should APIs never concatenate user input directly into SQL?', 'Slow performance', 'SQL Injection vulnerability', 'JSON parse errors', 'CORS failure', 'B', 'Prepared statements separate SQL structure from user data.', 5, 0),
(144, 28, 'Which header carries a Bearer JWT token?', 'Content-Type', 'Accept', 'Authorization', 'X-Frame-Options', 'C', 'Authorization: Bearer <token> is the RFC 6750 standard.', 5, 0),
(145, 29, 'The Zeroth Law of Thermodynamics defines:', 'Work', 'Entropy', 'Temperature & thermal equilibrium', 'Internal energy', 'C', 'It forms the basis of temperature measurement.', 5, 0),
(146, 29, 'An adiabatic process has zero:', 'Pressure change', 'Heat transfer', 'Volume change', 'Temperature change', 'B', 'Q = 0 in an adiabatic process.', 5, 0),
(147, 29, 'Which cycle has the highest possible thermal efficiency between two reservoirs?', 'Otto', 'Diesel', 'Carnot', 'Brayton', 'C', 'Carnot efficiency is the theoretical reversible limit.', 5, 0),
(148, 29, 'SI unit of entropy is:', 'J/K', 'J/kg', 'W/m', 'N/m²', 'A', 'ΔS = ΔQ/T has units of Joules per Kelvin.', 5, 0),
(149, 29, 'In an Otto cycle, heat addition takes place at constant:', 'Pressure', 'Volume', 'Temperature', 'Entropy', 'B', 'Spark-ignition Otto cycle models constant-volume combustion.', 5, 0),
(150, 30, 'Which PHP function safely hashes a password using bcrypt/argon2?', 'md5()', 'sha1()', 'password_hash()', 'base64_encode()', 'C', 'password_hash() uses strong salted adaptive hashing.', 5, 0),
(151, 30, 'Which MySQLi method binds parameters to prevent SQL injection?', 'query()', 'real_query()', 'bind_param()', 'multi_query()', 'C', 'Prepared statements with bind_param() safely parameterize inputs.', 5, 0),
(152, 30, 'What HTTP header prevents Clickjacking in modern browsers?', 'X-Frame-Options', 'Content-Length', 'ETag', 'Server', 'A', 'DENY or SAMEORIGIN blocks unauthorized iframe embedding.', 5, 0),
(153, 30, 'Which PHP function escapes HTML special characters to block XSS?', 'strip_tags()', 'htmlspecialchars()', 'addslashes()', 'trim()', 'B', 'htmlspecialchars($s, ENT_QUOTES, \"UTF-8\") neutralizes HTML injection.', 5, 0),
(154, 30, 'CSRF protection tokens should be verified using:', '== operator', 'strcmp()', 'hash_equals()', 'strlen()', 'C', 'hash_equals() prevents timing side-channel leaks.', 5, 0),
(155, 31, 'Which OSI layer handles IP routing and logical addressing?', 'Data Link', 'Network', 'Transport', 'Session', 'B', 'Layer 3 (Network) routes packets using IP addresses.', 5, 0),
(156, 31, 'Which transport protocol is connection-oriented and reliable?', 'UDP', 'IP', 'TCP', 'ARP', 'C', 'TCP provides 3-way handshake, ordering and retransmission.', 5, 0),
(157, 31, 'Default port number for HTTPS is:', '21', '80', '443', '3306', 'C', 'TLS-encrypted HTTP operates on TCP port 443.', 5, 0),
(158, 31, 'How many usable host addresses are in a /24 IPv4 subnet?', '256', '254', '252', '128', 'B', '256 total minus network and broadcast addresses = 254.', 5, 0),
(159, 31, 'Which protocol translates domain names to IP addresses?', 'DHCP', 'SMTP', 'DNS', 'ICMP', 'C', 'Domain Name System resolves hostnames to IP records.', 5, 0),
(160, 32, 'Which Docker file defines how a container image is built?', 'docker.json', 'Dockerfile', 'build.yml', 'container.ini', 'B', 'Dockerfile holds sequential image build instructions.', 5, 0),
(161, 32, 'Which Git command creates and switches to a new branch?', 'git merge -b', 'git checkout -b', 'git init -b', 'git branch -d', 'B', 'git checkout -b <name> (or git switch -c) creates & switches.', 5, 0),
(162, 32, 'In Linux, permission 755 allows owner to:', 'Read only', 'Read & Execute', 'Read, Write & Execute', 'Write only', 'C', '7 = r(4)+w(2)+x(1), 5 = r+x.', 5, 0),
(163, 32, 'What does CI in CI/CD stand for?', 'Cloud Integration', 'Continuous Integration', 'Code Indexing', 'Container Isolation', 'B', 'Frequent merges verified by automated builds/tests.', 5, 0),
(164, 32, 'Which AWS/Cloud model provides managed servers without OS patching?', 'IaaS', 'PaaS', 'On-Premise', 'Colocation', 'B', 'Platform as a Service abstracts OS & runtime management.', 5, 0),
(165, 33, 'Which process joins metals using a filler rod and electric arc?', 'Casting', 'Arc Welding', 'Boring', 'Knurling', 'B', 'Arc welding fuses base and filler metal using electric heat.', 5, 0),
(166, 33, 'Blowholes are common defects associated with:', 'Forging', 'Casting', 'Grinding', 'Rolling', 'B', 'Trapped gases during solidification cause blowholes.', 5, 0),
(167, 33, 'CNC stands for:', 'Computer Numerical Control', 'Central Network Chip', 'Circular Noise Curve', 'Cast Nickel Core', 'A', 'CNC automates machine tools with G-code programs.', 5, 0),
(168, 33, 'Which machine produces flat surfaces by removing chips with a rotating cutter?', 'Lathe', 'Milling Machine', 'Bending Brake', 'Drop Hammer', 'B', 'Milling uses multipoint rotating cutters.', 5, 0),
(169, 33, 'Vernier caliper is used to measure:', 'Hardness', 'Internal/external dimensions', 'Surface temperature', 'Torque', 'B', 'Measures outer, inner and depth dimensions precisely.', 5, 0),
(170, 34, 'OWASP #1 critical web risk involves:', 'Weak CSS', 'Broken Access Control', 'Large images', 'Slow fonts', 'B', 'Broken Access Control allows unauthorized actions/data access.', 5, 0),
(171, 34, 'Stored XSS executes when:', 'URL contains script', 'Malicious script saved in DB renders unescaped', 'User logs out', 'Server restarts', 'B', 'Persistent XSS affects every viewer of the unescaped output.', 5, 0),
(172, 34, 'Salting passwords defends primarily against:', 'DDoS attacks', 'Rainbow table attacks', 'DNS spoofing', 'ARP poisoning', 'B', 'Unique random salts prevent precomputed hash lookup.', 5, 0),
(173, 34, 'Principle of Least Privilege means:', 'Everyone is admin', 'Users get minimum access needed', 'Disable passwords', 'Share accounts', 'B', 'Limits blast radius of compromised credentials.', 5, 0),
(174, 34, 'HTTPS protects data in transit using:', 'Base64', 'TLS encryption', 'ROT13', 'Compression only', 'B', 'TLS provides confidentiality, integrity and server identity.', 5, 0),
(175, 35, 'Standard slump cone height for concrete workability test is:', '150 mm', '200 mm', '300 mm', '450 mm', 'C', 'IS 1199 slump cone is 300 mm tall.', 5, 0),
(176, 35, 'Which cement property increases with proper curing?', 'Segregation', 'Compressive strength', 'Shrinkage cracking', 'Bleeding', 'B', 'Moisture curing drives hydration and strength gain.', 5, 0),
(177, 35, 'Water-cement ratio mainly governs concrete:', 'Color', 'Strength & durability', 'Aggregate size', 'Steel grade', 'B', 'Lower w/c ratio increases compressive strength (Abrams\' Law).', 5, 0),
(178, 35, 'Bernoulli\'s equation expresses conservation of:', 'Mass', 'Momentum', 'Energy', 'Charge', 'C', 'Pressure + kinetic + potential head remains constant for ideal flow.', 5, 0),
(179, 35, 'Reynolds number distinguishes between:', 'Solid & liquid', 'Laminar & turbulent flow', 'Hot & cold', 'Open & closed pipe', 'B', 'Low Re indicates laminar; high Re indicates turbulent flow.', 5, 0),
(180, 36, 'Supervised machine learning trains on:', 'Unlabeled data only', 'Labeled input-output pairs', 'Random noise', 'CSS files', 'B', 'Labels guide regression or classification learning.', 5, 0),
(181, 36, 'Overfitting occurs when a model:', 'Performs poorly on training data', 'Memorizes training noise & fails to generalize', 'Runs too fast', 'Uses small weights', 'B', 'High training accuracy with poor validation accuracy signals overfitting.', 5, 0),
(182, 36, 'Which metric balances Precision and Recall?', 'MSE', 'F1-Score', 'RMSE', 'R²', 'B', 'F1 is the harmonic mean of Precision and Recall.', 5, 0),
(183, 36, 'If A:B = 2:3 and B:C = 4:5, what is A:C?', '8:15', '2:5', '6:20', '4:15', 'A', 'A:B:C = 8:12:15, so A:C = 8:15.', 5, 0),
(184, 36, 'A train 120m long crosses a pole in 6s. Its speed is:', '10 m/s', '20 m/s', '30 m/s', '72 m/s', 'B', 'Speed = Distance/Time = 120/6 = 20 m/s.', 5, 0),
(185, 6, 'Which keyword defines a function in Python?', 'func', 'def', 'function', 'lambda', 'B', 'def defines named functions in Python.', 5, 0),
(186, 6, 'Which Python type is immutable?', 'list', 'dict', 'tuple', 'set', 'C', 'Tuples cannot be modified after creation.', 5, 0),
(187, 6, 'What does len([10, 20, 30]) return?', '2', '3', '30', 'Error', 'B', 'len() returns the number of items in a sequence.', 5, 0),
(188, 20, 'Which planet is known as the Red Planet?', 'Venus', 'Mars', 'Jupiter', 'Saturn', 'B', 'Iron oxide dust gives Mars its reddish color.', 5, 0),
(189, 20, 'Who invented the World Wide Web?', 'Tim Berners-Lee', 'Bill Gates', 'Linus Torvalds', 'Alan Turing', 'A', 'Tim Berners-Lee proposed and built the WWW in 1989.', 5, 0),
(190, 20, 'What is the chemical symbol for Gold?', 'Ag', 'Gd', 'Au', 'Fe', 'C', 'Au comes from the Latin word aurum.', 5, 0);

-- --------------------------------------------------------

--
-- Table structure for table `quizzes`
--

CREATE TABLE `quizzes` (
  `id` int(11) NOT NULL,
  `college_id` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `session_id` int(11) DEFAULT NULL,
  `category_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `difficulty` enum('Easy','Medium','Hard') NOT NULL DEFAULT 'Medium',
  `class` varchar(60) NOT NULL DEFAULT 'All',
  `timer_minutes` int(11) NOT NULL DEFAULT 10,
  `pass_percentage` int(11) NOT NULL DEFAULT 60,
  `total_marks` int(11) NOT NULL DEFAULT 100,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `allow_student_review` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `duplicated_from_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `mode` enum('exam','practice','adaptive') NOT NULL DEFAULT 'exam',
  `negative_marking` tinyint(1) NOT NULL DEFAULT 0,
  `negative_value` decimal(5,2) NOT NULL DEFAULT 0.25,
  `schedule_start` datetime DEFAULT NULL,
  `schedule_end` datetime DEFAULT NULL,
  `semester_id` int(11) DEFAULT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `max_tab_warnings` int(11) NOT NULL DEFAULT 3,
  `tab_warning_action` enum('warn','pause','auto_submit','lock') NOT NULL DEFAULT 'warn',
  `is_scheduled` tinyint(1) NOT NULL DEFAULT 0,
  `target_semester` varchar(100) DEFAULT NULL,
  `timezone` varchar(50) NOT NULL DEFAULT 'Asia/Kolkata',
  `email_notified` tinyint(1) NOT NULL DEFAULT 0,
  `attempt_limit` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `learning_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `one_question_per_page` tinyint(1) NOT NULL DEFAULT 1,
  `randomize_questions` tinyint(1) NOT NULL DEFAULT 0,
  `shuffle_options` tinyint(1) NOT NULL DEFAULT 0,
  `tab_monitor_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `tab_monitor_threshold` int(11) NOT NULL DEFAULT 3,
  `enable_watermark` tinyint(1) NOT NULL DEFAULT 1,
  `enable_policy_notice` tinyint(1) NOT NULL DEFAULT 1,
  `enable_webcam` tinyint(1) NOT NULL DEFAULT 0,
  `require_screen_share` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quizzes`
--

INSERT INTO `quizzes` (`id`, `college_id`, `department_id`, `session_id`, `category_id`, `title`, `description`, `difficulty`, `class`, `timer_minutes`, `pass_percentage`, `total_marks`, `status`, `allow_student_review`, `created_by`, `duplicated_from_id`, `created_at`, `start_date`, `end_date`, `mode`, `negative_marking`, `negative_value`, `schedule_start`, `schedule_end`, `semester_id`, `subject_id`, `max_tab_warnings`, `tab_warning_action`, `is_scheduled`, `target_semester`, `timezone`, `email_notified`, `attempt_limit`, `learning_enabled`, `one_question_per_page`, `randomize_questions`, `shuffle_options`, `tab_monitor_enabled`, `tab_monitor_threshold`, `enable_watermark`, `enable_policy_notice`, `enable_webcam`, `require_screen_share`) VALUES
(2, 1, 1, NULL, 1, 'python', '', 'Medium', '', 30, 40, 20, 'active', 0, 3, NULL, '2026-09-12 15:51:03', NULL, NULL, 'exam', 0, 0.25, NULL, NULL, NULL, NULL, 1, 'auto_submit', 0, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 1, 1, 1, 3, 1, 1, 0, 1),
(3, 1, 1, NULL, 1, 'java', 'java', 'Easy', '', 30, 40, 5, 'active', 0, 2, NULL, '2026-09-12 16:05:03', NULL, NULL, 'exam', 0, 0.25, NULL, NULL, NULL, NULL, 3, 'lock', 0, NULL, 'Asia/Kolkata', 0, 1, 1, 1, 0, 0, 1, 3, 1, 1, 0, 1),
(4, 1, 1, NULL, 1, 'Python', '', 'Easy', '', 30, 40, 10, 'active', 1, 2, NULL, '2026-09-13 11:10:43', NULL, NULL, 'exam', 0, 0.25, NULL, NULL, NULL, NULL, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 0, 0, 1, 3, 1, 1, 0, 1),
(5, 1, 1, NULL, 2, 'iot', 'ggn', 'Hard', '', 30, 40, 5, 'active', 0, 2, NULL, '2026-09-13 11:29:06', NULL, NULL, 'exam', 0, 0.25, NULL, NULL, NULL, NULL, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 0, 0, 1, 3, 1, 1, 0, 1),
(6, NULL, NULL, NULL, 1, 'Python Quick Check', 'dgh', 'Medium', '', 30, 40, 25, 'active', 0, NULL, NULL, '2026-09-13 11:39:57', NULL, NULL, 'exam', 0, 0.25, NULL, NULL, NULL, NULL, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 5, 0, 1, 0, 0, 1, 3, 1, 1, 0, 1),
(7, 1, 1, NULL, 3, 'CHASM', '', 'Medium', '', 30, 20, 5, 'active', 0, 2, NULL, '2026-09-13 15:34:15', NULL, NULL, 'exam', 0, 0.25, NULL, NULL, NULL, NULL, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 0, 1, 0, 0, 1, 3, 1, 1, 0, 1),
(8, 1, 1, NULL, 4, 'SecExam 20Q 451d143d', 'Security Test 20Q Exam', 'Medium', 'All', 30, 50, 80, 'active', 0, 5, NULL, '2026-10-11 16:51:13', NULL, NULL, 'exam', 0, 0.25, NULL, NULL, NULL, NULL, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 5, 0, 1, 1, 1, 1, 3, 1, 1, 0, 1),
(9, 1, 1, NULL, 4, 'DisabledExam 451d143d', 'Disabled Features Exam', 'Easy', '', 15, 50, 40, 'active', 0, 5, NULL, '2026-10-11 16:51:17', NULL, NULL, 'exam', 0, 0.25, NULL, NULL, NULL, NULL, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 5, 0, 0, 0, 0, 0, 3, 0, 0, 0, 1),
(10, 1, 2, NULL, 2, 'Java', '', 'Easy', '', 30, 40, 10, 'active', 0, 5, NULL, '2026-10-30 13:43:00', NULL, NULL, 'exam', 0, 0.25, NULL, NULL, NULL, NULL, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 0, 1, 0, 0, 1, 3, 1, 1, 0, 1),
(11, 1, 1, NULL, 5, 'Software Testing', '', 'Hard', 'Sem 1', 30, 40, 15, 'active', 1, 5, NULL, '2026-10-30 15:24:09', NULL, NULL, 'exam', 0, 0.25, NULL, NULL, NULL, NULL, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 0, 1, 0, 0, 1, 1, 1, 1, 0, 1),
(12, 1, 2, NULL, 1, 'ai and ml', '', 'Medium', 'Sem 1', 30, 40, 5, 'active', 0, NULL, NULL, '2026-12-10 15:57:22', NULL, NULL, 'exam', 0, 0.25, NULL, NULL, NULL, NULL, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 0, 0, 1, 3, 1, 1, 0, 1),
(16, 1, 1, 1, 5, 'PHP & MySQL Fundamentals', 'Core PHP syntax, PDO/MySQLi, sessions, and web security.', 'Medium', 'Sem 5', 15, 40, 5, 'active', 1, 30, NULL, '2026-12-11 18:22:19', NULL, NULL, 'exam', 0, 0.25, NULL, NULL, 5, 4, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 1, 1, 1, 3, 1, 1, 0, 1),
(17, 1, 1, 1, 5, 'DBMS & SQL Mastery', 'Normalization, joins, keys, and ACID transactions.', 'Medium', 'Sem 3', 15, 40, 5, 'active', 1, 31, NULL, '2026-12-11 18:22:19', NULL, NULL, 'exam', 0, 0.25, NULL, NULL, 3, 2, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 1, 1, 1, 3, 1, 1, 0, 1),
(18, 1, 1, 1, 5, 'C Programming Basics', 'Pointers, loops, arrays, and memory management.', 'Easy', 'Sem 1', 15, 40, 5, 'active', 1, 32, NULL, '2026-12-11 18:22:19', NULL, NULL, 'exam', 0, 0.25, NULL, NULL, 1, 1, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 1, 1, 1, 3, 1, 1, 0, 1),
(19, 1, 1, NULL, 1, 'Software Testing', '', 'Hard', 'Sem 4', 30, 40, 15, 'active', 0, 3, 11, '2026-12-11 18:45:42', NULL, NULL, 'exam', 0, 0.25, NULL, NULL, NULL, NULL, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 0, 1, 1, 1, 1, 1, 1, 1),
(20, 1, 1, NULL, 5, 'General Knowledge Challenge', '', 'Easy', 'Sem 1', 5, 40, 25, 'active', 0, 15, NULL, '2026-12-12 11:46:29', NULL, NULL, 'exam', 0, 0.25, NULL, NULL, NULL, NULL, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 0, 1, 1, 1, 1, 3, 1, 1, 1, 1),
(21, 1, 1, 4, 6, 'C Programming Basics (2024-25 Archive)', 'Historical Sem 1 assessment on loops, arrays, pointers and functions.', 'Easy', 'Sem 1', 20, 40, 25, 'active', 1, 32, NULL, '2024-10-12 10:00:00', NULL, NULL, 'exam', 0, 0.00, NULL, NULL, 1, 1, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 0, 0, 1, 3, 1, 1, 0, 0),
(22, 1, 1, 4, 7, 'SQL & Normalization Fundamentals (2024-25)', 'Past Sem 3 exam covering SELECT, JOIN, GROUP BY and 1NF–3NF.', 'Medium', 'Sem 3', 25, 40, 25, 'active', 1, 31, NULL, '2025-02-18 11:00:00', NULL, NULL, 'exam', 0, 0.00, NULL, NULL, 3, 2, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 0, 0, 1, 3, 1, 1, 0, 0),
(23, 1, 2, 4, 8, 'Engineering Mechanics Final (2024-25)', 'Equilibrium, friction, trusses and center of gravity assessment.', 'Medium', 'Sem 1', 30, 40, 25, 'active', 1, 33, NULL, '2024-11-20 10:00:00', NULL, NULL, 'exam', 0, 0.00, NULL, NULL, 1, 6, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 0, 1, 0, 0, 1, 3, 1, 1, 0, 0),
(24, 1, 1, 3, 6, 'Java OOP & Collections (2025-26)', 'Annual assessment on inheritance, polymorphism, exceptions and HashMap.', 'Medium', 'Sem 2', 25, 40, 25, 'active', 1, 32, NULL, '2025-09-25 10:00:00', NULL, NULL, 'exam', 1, 0.25, NULL, NULL, 2, 9, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 0, 0, 1, 3, 1, 1, 0, 0),
(25, 1, 1, 3, 7, 'Data Structures & Algorithms (2025-26)', 'Stacks, queues, trees, graphs and sorting complexity.', 'Hard', 'Sem 3', 30, 40, 25, 'active', 1, 31, NULL, '2025-11-14 14:00:00', NULL, NULL, 'exam', 1, 0.50, NULL, NULL, 3, 3, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 0, 0, 1, 3, 1, 1, 0, 1),
(26, 1, 1, 3, 7, 'Operating Systems Mid-Sem (2025-26)', 'CPU scheduling, paging, deadlocks and semaphores.', 'Hard', 'Sem 4', 30, 40, 25, 'active', 1, 30, NULL, '2026-03-10 10:00:00', NULL, NULL, 'exam', 0, 0.00, NULL, NULL, 4, 10, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 0, 0, 1, 3, 1, 1, 1, 1),
(27, 1, 2, 3, 8, 'Surveying & Leveling Exam (2025-26)', 'Theodolite, dumpy level, contouring and bearing calculations.', 'Medium', 'Sem 3', 25, 40, 25, 'active', 1, 33, NULL, '2025-10-22 10:00:00', NULL, NULL, 'exam', 0, 0.00, NULL, NULL, 3, 7, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 0, 0, 1, 3, 1, 1, 0, 0),
(28, 1, 3, 3, 6, 'Web Technologies & REST APIs (2025-26)', 'HTTP status codes, JSON envelopes, CORS and secure input validation.', 'Medium', 'Sem 3', 20, 40, 25, 'active', 1, 45, NULL, '2026-02-05 11:00:00', NULL, NULL, 'exam', 0, 0.00, NULL, NULL, 3, 16, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 0, 0, 1, 3, 1, 1, 0, 0),
(29, 1, 4, 3, 8, 'Thermodynamics & Cycles (2025-26)', 'First/second law, Carnot, Otto and Diesel cycle efficiency.', 'Medium', 'Sem 3', 25, 40, 25, 'active', 1, 46, NULL, '2026-03-19 10:00:00', NULL, NULL, 'exam', 0, 0.00, NULL, NULL, 3, 19, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 0, 0, 1, 3, 1, 1, 0, 0),
(30, 1, 1, 1, 6, 'PHP 8 & MySQLi Proctored Exam (2026-27)', 'Webcam & screen-share enabled exam on prepared statements, CSRF and sessions.', 'Hard', 'Sem 5', 30, 40, 25, 'active', 1, 30, NULL, '2026-11-05 10:00:00', NULL, NULL, 'exam', 1, 0.25, '2026-11-05 10:00:00', '2027-01-31 23:59:00', 5, 4, 3, 'warn', 1, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 0, 0, 1, 3, 1, 1, 1, 1),
(31, 1, 1, 1, 7, 'Computer Networks Mastery (2026-27)', 'OSI layers, TCP/UDP, subnetting, DNS and HTTPS TLS.', 'Medium', 'Sem 5', 25, 40, 25, 'active', 1, 30, NULL, '2026-12-01 09:00:00', NULL, NULL, 'exam', 0, 0.00, NULL, NULL, 5, 5, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 0, 0, 1, 3, 1, 1, 0, 1),
(32, 1, 3, 1, 6, 'Cloud & DevOps Practice Pack (2026-27)', 'Adaptive practice covering Docker, CI/CD, Git and Linux permissions.', 'Easy', 'All', 15, 40, 25, 'active', 1, 45, NULL, '2026-12-10 09:00:00', NULL, NULL, 'practice', 0, 0.00, NULL, NULL, 5, 17, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 0, 0, 1, 3, 1, 1, 0, 0),
(33, 1, 4, 1, 8, 'Manufacturing Processes Quiz (2026-27)', 'Welding, casting defects, lathes and CNC basics.', 'Medium', 'Sem 5', 20, 40, 25, 'active', 1, 46, NULL, '2026-12-12 09:30:00', NULL, NULL, 'exam', 0, 0.00, NULL, NULL, 5, 20, 3, 'warn', 0, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 0, 0, 1, 3, 1, 1, 0, 0),
(34, 1, 1, 1, 7, 'Cyber Security Final Exam (Jan 2027)', 'Scheduled proctored final covering OWASP Top 10, XSS, SQLi & hashing.', 'Hard', 'Sem 6', 45, 40, 25, 'active', 0, 30, NULL, '2026-12-26 10:00:00', NULL, NULL, 'exam', 1, 0.50, '2027-01-18 10:00:00', '2027-01-25 18:00:00', 6, 11, 3, 'warn', 1, NULL, 'Asia/Kolkata', 0, 0, 0, 1, 0, 0, 1, 3, 1, 1, 1, 1),
(35, 1, 2, 1, 8, 'Concrete & Hydraulics Assessment (Feb 2027)', 'Upcoming scheduled Civil Engineering assessment for even semesters.', 'Medium', 'Sem 4', 30, 40, 25, 'active', 0, 33, NULL, '2026-12-26 11:00:00', NULL, NULL, 'exam', 0, 0.00, '2027-02-10 10:00:00', '2027-02-17 17:00:00', 4, 13, 3, 'warn', 1, NULL, 'Asia/Kolkata', 0, 0, 0, 1, 0, 0, 1, 3, 1, 1, 1, 1),
(36, 1, 1, 2, 1, 'Annual Aptitude & AI Readiness (2027-28)', 'Future scheduled readiness diagnostic for next academic session 2027-28.', 'Medium', 'All', 30, 40, 25, 'active', 0, 15, NULL, '2026-12-27 09:00:00', NULL, NULL, 'adaptive', 0, 0.00, '2027-07-12 09:00:00', '2027-07-20 18:00:00', 1, NULL, 3, 'warn', 1, NULL, 'Asia/Kolkata', 0, 0, 1, 1, 0, 0, 1, 3, 1, 1, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `quiz_attempts`
--

CREATE TABLE `quiz_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `status` enum('in_progress','submitted') NOT NULL DEFAULT 'in_progress',
  `started_at` datetime NOT NULL DEFAULT current_timestamp(),
  `deadline` datetime NOT NULL,
  `snapshot_json` longtext NOT NULL,
  `answers_json` longtext DEFAULT NULL,
  `result_id` int(11) DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `active_slot` tinyint(4) GENERATED ALWAYS AS (case when `status` = 'in_progress' then 1 else NULL end) STORED,
  `question_order` text DEFAULT NULL,
  `option_orders` longtext DEFAULT NULL,
  `security_settings` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quiz_attempts`
--

INSERT INTO `quiz_attempts` (`id`, `user_id`, `quiz_id`, `status`, `started_at`, `deadline`, `snapshot_json`, `answers_json`, `result_id`, `submitted_at`, `updated_at`, `question_order`, `option_orders`, `security_settings`) VALUES
(1, 3, 2, 'submitted', '2026-09-12 16:01:22', '2026-09-12 16:31:22', '{\"quiz\":{\"id\":2,\"college_id\":null,\"department_id\":null,\"category_id\":1,\"title\":\"python\",\"description\":\"\",\"difficulty\":\"Medium\",\"class\":\"\",\"timer_minutes\":30,\"pass_percentage\":40,\"total_marks\":20,\"status\":\"active\",\"allow_student_review\":0,\"created_by\":1,\"duplicated_from_id\":null,\"created_at\":\"2026-09-12 15:51:03\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":0},\"questions\":[{\"id\":1,\"quiz_id\":2,\"question_text\":\"Which of the following statements about Python\'s default mutable arguments is true?\",\"option_a\":\"The default value is evaluated only once when the function is defined.\",\"option_b\":\"The default value is re-evaluated each time the function is called.\",\"option_c\":\"Mutable defaults are automatically copied for each call.\",\"option_d\":\"Python raises a TypeError if a mutable object is used as a default.\",\"correct_option\":\"A\",\"explanation\":\"Default values are evaluated at function definition time, so a mutable default like a list retains changes across calls.\",\"marks\":4,\"negative_marks\":1},{\"id\":2,\"quiz_id\":2,\"question_text\":\"What will be the output of the following code?\\n\\n```python\\nimport itertools\\nresult = list(itertools.islice((x*x for x in range(10)), 3, 6))\\nprint(result)\\n```\",\"option_a\":\"[9, 16, 25]\",\"option_b\":\"[4, 9, 16]\",\"option_c\":\"[16, 25, 36]\",\"option_d\":\"[25, 36, 49]\",\"correct_option\":\"C\",\"explanation\":\"islice starts at index 3 (0\\u2011based) and stops before 6, yielding squares of 3, 4, and 5: 9, 16, 25? Actually squares: 3^2=9, 4^2=16, 5^2=25. Wait index 3 corresponds to x=3, so result is [9,16,25]. The correct option is the first one. Correction: the correct answer is option 0.\",\"marks\":4,\"negative_marks\":1},{\"id\":3,\"quiz_id\":2,\"question_text\":\"Which of the following will correctly create a dictionary that maps each character in the string \\\"abc\\\" to its ASCII value?\",\"option_a\":\"{c: ord(c) for c in \\\"abc\\\"}\",\"option_b\":\"{c: ord(c) for c in [\'a\', \'b\', \'c\']}\",\"option_c\":\"dict(zip(\'abc\', map(ord, \'abc\')))\",\"option_d\":\"All of the above\",\"correct_option\":\"D\",\"explanation\":\"All three snippets produce {\'a\': 97, \'b\': 98, \'c\': 99}.\",\"marks\":4,\"negative_marks\":1},{\"id\":4,\"quiz_id\":2,\"question_text\":\"In Python\'s asyncio library, which method is used to schedule a coroutine to run as soon as possible on the event loop?\",\"option_a\":\"loop.run_until_complete()\",\"option_b\":\"asyncio.create_task()\",\"option_c\":\"loop.call_soon()\",\"option_d\":\"asyncio.gather()\",\"correct_option\":\"B\",\"explanation\":\"asyncio.create_task() wraps a coroutine in a Task and schedules it for execution on the running event loop.\",\"marks\":4,\"negative_marks\":1},{\"id\":5,\"quiz_id\":2,\"question_text\":\"Consider the following code:\\n\\n```python\\nclass A:\\n    def __init__(self):\\n        self.val = 1\\n    def __add__(self, other):\\n        return self.val + other.val\\n\\nclass B(A):\\n    def __init__(self):\\n        super().__init__()\\n        self.val = 2\\n\\nx = A()\\ny = B()\\nprint(x + y)\\n```\",\"option_a\":\"1\",\"option_b\":\"2\",\"option_c\":\"3\",\"option_d\":\"TypeError\",\"correct_option\":\"C\",\"explanation\":\"A.__add__ adds the \'val\' attributes of both objects: 1 + 2 = 3.\",\"marks\":4,\"negative_marks\":1}]}', '{\"1\":\"A\",\"2\":\"A\",\"3\":\"A\",\"4\":\"A\",\"5\":\"A\"}', 1, '2026-09-12 16:01:41', '2026-09-12 16:01:41', NULL, NULL, NULL),
(2, 3, 3, 'submitted', '2026-09-13 10:44:36', '2026-09-13 11:14:36', '{\"quiz\":{\"id\":3,\"college_id\":1,\"department_id\":1,\"category_id\":1,\"title\":\"java\",\"description\":\"java\",\"difficulty\":\"Easy\",\"class\":\"\",\"timer_minutes\":30,\"pass_percentage\":40,\"total_marks\":5,\"status\":\"active\",\"allow_student_review\":0,\"created_by\":2,\"duplicated_from_id\":null,\"created_at\":\"2026-09-12 16:05:03\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":1,\"learning_enabled\":0},\"questions\":[{\"id\":6,\"quiz_id\":3,\"question_text\":\"Which of the following statements about the \'final\' keyword in Java is true?\",\"option_a\":\"A final variable can be reassigned after its initial assignment.\",\"option_b\":\"A final method can be overridden in a subclass.\",\"option_c\":\"A final class cannot be subclassed.\",\"option_d\":\"A final parameter can be modified within the method body.\",\"correct_option\":\"C\",\"explanation\":\"A class declared as final cannot be extended, preventing inheritance.\",\"marks\":1,\"negative_marks\":0},{\"id\":7,\"quiz_id\":3,\"question_text\":\"What will be the output of the following code snippet?\\n\\nint[] arr = {1, 2, 3, 4};\\nSystem.out.println(arr[2]);\",\"option_a\":\"2\",\"option_b\":\"3\",\"option_c\":\"4\",\"option_d\":\"Compilation error\",\"correct_option\":\"B\",\"explanation\":\"Array indices start at 0, so arr[2] refers to the third element, which is 3.\",\"marks\":1,\"negative_marks\":0},{\"id\":8,\"quiz_id\":3,\"question_text\":\"Which access modifier allows a class member to be accessed from any other class in the same package and also from subclasses in different packages?\",\"option_a\":\"private\",\"option_b\":\"default (package\\u2011private)\",\"option_c\":\"protected\",\"option_d\":\"public\",\"correct_option\":\"C\",\"explanation\":\"The protected modifier provides package access and also allows access from subclasses outside the package.\",\"marks\":1,\"negative_marks\":0},{\"id\":9,\"quiz_id\":3,\"question_text\":\"What is the result of the expression \\\"Hello\\\" + 5 + 3 in Java?\",\"option_a\":\"\\\"Hello8\\\"\",\"option_b\":\"\\\"Hello53\\\"\",\"option_c\":\"\\\"Hello35\\\"\",\"option_d\":\"Compilation error\",\"correct_option\":\"B\",\"explanation\":\"String concatenation is evaluated left\\u2011to\\u2011right, so \\\"Hello\\\" + 5 yields \\\"Hello5\\\", then + 3 yields \\\"Hello53\\\".\",\"marks\":1,\"negative_marks\":0},{\"id\":10,\"quiz_id\":3,\"question_text\":\"Which of the following correctly creates an immutable List containing the elements \\\"A\\\", \\\"B\\\", and \\\"C\\\" in Java 9 or later?\",\"option_a\":\"List<String> list = List.of(\\\"A\\\", \\\"B\\\", \\\"C\\\");\",\"option_b\":\"List<String> list = Arrays.asList(\\\"A\\\", \\\"B\\\", \\\"C\\\");\",\"option_c\":\"List<String> list = new ArrayList<>(Arrays.asList(\\\"A\\\", \\\"B\\\", \\\"C\\\"));\",\"option_d\":\"List<String> list = Collections.unmodifiableList(Arrays.asList(\\\"A\\\", \\\"B\\\", \\\"C\\\"));\",\"correct_option\":\"A\",\"explanation\":\"List.of creates an immutable list directly; the other options produce mutable lists or require extra steps.\",\"marks\":1,\"negative_marks\":0}]}', '{\"6\":\"A\",\"7\":\"A\",\"8\":\"A\",\"9\":\"A\",\"10\":\"A\"}', 2, '2026-09-13 11:06:09', '2026-09-13 11:06:09', NULL, NULL, NULL),
(3, 3, 4, 'submitted', '2026-09-13 11:12:38', '2026-09-13 11:42:38', '{\"quiz\":{\"id\":4,\"college_id\":1,\"department_id\":1,\"category_id\":1,\"title\":\"Python\",\"description\":\"\",\"difficulty\":\"Easy\",\"class\":\"\",\"timer_minutes\":30,\"pass_percentage\":40,\"total_marks\":10,\"status\":\"active\",\"allow_student_review\":0,\"created_by\":2,\"duplicated_from_id\":null,\"created_at\":\"2026-09-13 11:10:43\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":0},\"questions\":[{\"id\":11,\"quiz_id\":4,\"question_text\":\"Which of the following is the correct way to print \\\"Hello, World!\\\" in Python?\",\"option_a\":\"print(\\\"Hello, World!\\\")\",\"option_b\":\"echo \\\"Hello, World!\\\"\",\"option_c\":\"Console.WriteLine(\\\"Hello, World!\\\")\",\"option_d\":\"printf(\\\"Hello, World!\\\")\",\"correct_option\":\"A\",\"explanation\":\"Python uses the print() function to output text.\",\"marks\":2,\"negative_marks\":1},{\"id\":12,\"quiz_id\":4,\"question_text\":\"What is the correct file extension for a Python script?\",\"option_a\":\".py\",\"option_b\":\".txt\",\"option_c\":\".java\",\"option_d\":\".exe\",\"correct_option\":\"A\",\"explanation\":\"Python source files typically end with .py.\",\"marks\":2,\"negative_marks\":1},{\"id\":13,\"quiz_id\":4,\"question_text\":\"Which of these data types is mutable in Python?\",\"option_a\":\"list\",\"option_b\":\"tuple\",\"option_c\":\"string\",\"option_d\":\"int\",\"correct_option\":\"A\",\"explanation\":\"Lists can be modified after creation, unlike tuples, strings, and integers.\",\"marks\":2,\"negative_marks\":1},{\"id\":14,\"quiz_id\":4,\"question_text\":\"How do you start a comment in Python?\",\"option_a\":\"# This is a comment\",\"option_b\":\"\\/\\/ This is a comment\",\"option_c\":\"\\/* This is a comment *\\/\",\"option_d\":\"<!-- This is a comment -->\",\"correct_option\":\"A\",\"explanation\":\"Python uses the hash symbol (#) for single-line comments.\",\"marks\":2,\"negative_marks\":1},{\"id\":15,\"quiz_id\":4,\"question_text\":\"What will be the output of the following code?\\n\\nx = 5\\nx += 3\\nprint(x)\",\"option_a\":\"8\",\"option_b\":\"5\",\"option_c\":\"3\",\"option_d\":\"Error\",\"correct_option\":\"A\",\"explanation\":\"The += operator adds 3 to x, resulting in 8.\",\"marks\":2,\"negative_marks\":1}]}', '{\"11\":\"B\",\"12\":\"B\",\"13\":\"B\",\"14\":\"B\",\"15\":\"B\"}', 3, '2026-09-13 11:16:03', '2026-09-13 11:16:03', NULL, NULL, NULL),
(4, 3, 5, 'submitted', '2026-09-13 11:29:27', '2026-09-13 11:59:27', '{\"quiz\":{\"id\":5,\"college_id\":1,\"department_id\":1,\"category_id\":2,\"title\":\"iot\",\"description\":\"ggn\",\"difficulty\":\"Hard\",\"class\":\"\",\"timer_minutes\":30,\"pass_percentage\":40,\"total_marks\":5,\"status\":\"active\",\"allow_student_review\":0,\"created_by\":2,\"duplicated_from_id\":null,\"created_at\":\"2026-09-13 11:29:06\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":0},\"questions\":[{\"id\":16,\"quiz_id\":5,\"question_text\":\"In a typical PLC scan cycle, which of the following statements best describes the relationship between the scan time and deterministic real\\u2011time control requirements?\",\"option_a\":\"The scan time must be constant and shorter than the smallest control loop period to guarantee deterministic behavior.\",\"option_b\":\"The scan time can vary, but the PLC guarantees that input sampling occurs at the start of each scan regardless of execution time.\",\"option_c\":\"A variable scan time is acceptable as long as the PLC inserts a wait state to align the end of the cycle with a fixed period.\",\"option_d\":\"Deterministic control is achieved by prioritizing output updates over input processing within the scan.\",\"correct_option\":\"A\",\"explanation\":\"Deterministic control requires a fixed, known scan time that is shorter than the fastest loop period; otherwise timing jitter can violate real\\u2011time constraints.\",\"marks\":1,\"negative_marks\":0},{\"id\":17,\"quiz_id\":5,\"question_text\":\"Which property distinguishes the RRT* algorithm from the basic Rapidly\\u2011exploring Random Tree (RRT) in robot path planning?\",\"option_a\":\"RRT* guarantees asymptotic optimality of the path cost as the number of samples approaches infinity.\",\"option_b\":\"RRT* expands the tree using a deterministic grid rather than random sampling.\",\"option_c\":\"RRT* eliminates the need for collision checking by using probabilistic safety margins.\",\"option_d\":\"RRT* can only be applied to holonomic robots, whereas RRT works for non\\u2011holonomic systems.\",\"correct_option\":\"A\",\"explanation\":\"RRT* improves upon RRT by rewiring the tree to achieve asymptotic optimality, meaning the solution converges to the optimal path with enough samples.\",\"marks\":1,\"negative_marks\":0},{\"id\":18,\"quiz_id\":5,\"question_text\":\"In a distributed automation system employing the Raft consensus algorithm, which of the following events triggers a leader election?\",\"option_a\":\"A follower does not receive a heartbeat from the current leader within its election timeout.\",\"option_b\":\"A candidate receives a majority of AppendEntries RPC responses.\",\"option_c\":\"A leader receives a client request that cannot be appended to its log.\",\"option_d\":\"A follower detects a log entry with a higher term than its own.\",\"correct_option\":\"A\",\"explanation\":\"Raft initiates a new election when a follower\'s election timeout expires without receiving a heartbeat, prompting it to become a candidate.\",\"marks\":1,\"negative_marks\":0},{\"id\":19,\"quiz_id\":5,\"question_text\":\"When verifying a model\\u2011based design of a safety\\u2011critical controller using Linear Temporal Logic (LTL), which of the following specifications expresses that \\\"the emergency stop signal is eventually asserted after a fault is detected\\\"?\",\"option_a\":\"G ( fault_detected \\u2192 F emergency_stop )\",\"option_b\":\"F ( fault_detected \\u2227 X emergency_stop )\",\"option_c\":\"G ( emergency_stop \\u2192 F fault_detected )\",\"option_d\":\"X ( fault_detected \\u2192 G emergency_stop )\",\"correct_option\":\"A\",\"explanation\":\"The LTL formula G ( fault_detected \\u2192 F emergency_stop ) states that globally, whenever a fault is detected, it is eventually followed by an emergency stop.\",\"marks\":1,\"negative_marks\":0},{\"id\":20,\"quiz_id\":5,\"question_text\":\"In OPC UA\'s security model, which layer is primarily responsible for ensuring message integrity and confidentiality during communication?\",\"option_a\":\"Secure Channel\",\"option_b\":\"Session\",\"option_c\":\"Subscription\",\"option_d\":\"Endpoint\",\"correct_option\":\"A\",\"explanation\":\"The Secure Channel layer establishes encryption and signing, providing confidentiality and integrity for all messages exchanged over it.\",\"marks\":1,\"negative_marks\":0}]}', '{\"16\":\"B\",\"18\":\"B\",\"17\":\"B\",\"20\":\"B\",\"19\":\"A\"}', 4, '2026-09-13 11:31:00', '2026-09-13 11:31:00', NULL, NULL, NULL),
(5, 3, 6, 'submitted', '2026-09-13 15:07:19', '2026-09-13 15:37:19', '{\"quiz\":{\"id\":6,\"college_id\":null,\"department_id\":null,\"category_id\":1,\"title\":\"Pyton\",\"description\":\"dgh\",\"difficulty\":\"Medium\",\"class\":\"\",\"timer_minutes\":30,\"pass_percentage\":40,\"total_marks\":2,\"status\":\"active\",\"allow_student_review\":0,\"created_by\":null,\"duplicated_from_id\":null,\"created_at\":\"2026-09-13 11:39:57\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":5,\"learning_enabled\":0},\"questions\":[{\"id\":21,\"quiz_id\":6,\"question_text\":\"In OPC UA\'s security model, which layer is primarily responsible for ensuring message integrity and confidentiality during communication?\",\"option_a\":\"Secure Channel\",\"option_b\":\"Session\",\"option_c\":\"Subscription\",\"option_d\":\"Endpoint\",\"correct_option\":\"A\",\"explanation\":\"The Secure Channel layer establishes encryption and signing, providing confidentiality and integrity for all messages exchanged over it.\",\"marks\":1,\"negative_marks\":0},{\"id\":22,\"quiz_id\":6,\"question_text\":\"When verifying a model\\u2011based design of a safety\\u2011critical controller using Linear Temporal Logic (LTL), which of the following specifications expresses that \\\"the emergency stop signal is eventually asserted after a fault is detected\\\"?\",\"option_a\":\"G ( fault_detected \\u2192 F emergency_stop )\",\"option_b\":\"F ( fault_detected \\u2227 X emergency_stop )\",\"option_c\":\"G ( emergency_stop \\u2192 F fault_detected )\",\"option_d\":\"X ( fault_detected \\u2192 G emergency_stop )\",\"correct_option\":\"A\",\"explanation\":\"The LTL formula G ( fault_detected \\u2192 F emergency_stop ) states that globally, whenever a fault is detected, it is eventually followed by an emergency stop.\",\"marks\":1,\"negative_marks\":0}]}', '{\"21\":\"A\",\"22\":\"A\"}', 5, '2026-09-13 15:08:29', '2026-09-13 15:08:29', NULL, NULL, NULL),
(9, 7, 9, 'submitted', '2026-10-11 16:59:42', '2026-10-11 17:14:42', '{\"quiz\":{\"id\":9,\"college_id\":null,\"department_id\":null,\"category_id\":4,\"title\":\"DisabledExam 451d143d\",\"description\":\"Disabled Features Exam\",\"difficulty\":\"Easy\",\"class\":\"All\",\"timer_minutes\":15,\"pass_percentage\":50,\"total_marks\":40,\"status\":\"active\",\"allow_student_review\":1,\"created_by\":8,\"duplicated_from_id\":null,\"created_at\":\"2026-10-11 16:51:17\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":5,\"learning_enabled\":0,\"one_question_per_page\":0,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":0,\"tab_monitor_threshold\":3,\"enable_watermark\":0,\"enable_policy_notice\":0},\"questions\":[{\"id\":48,\"quiz_id\":9,\"question_text\":\"Unshuffled Q 1\",\"option_a\":\"A\",\"option_b\":\"B\",\"option_c\":\"C\",\"option_d\":\"D\",\"correct_option\":\"A\",\"explanation\":null,\"marks\":4,\"negative_marks\":0},{\"id\":49,\"quiz_id\":9,\"question_text\":\"Unshuffled Q 2\",\"option_a\":\"A\",\"option_b\":\"B\",\"option_c\":\"C\",\"option_d\":\"D\",\"correct_option\":\"A\",\"explanation\":null,\"marks\":4,\"negative_marks\":0},{\"id\":50,\"quiz_id\":9,\"question_text\":\"Unshuffled Q 3\",\"option_a\":\"A\",\"option_b\":\"B\",\"option_c\":\"C\",\"option_d\":\"D\",\"correct_option\":\"A\",\"explanation\":null,\"marks\":4,\"negative_marks\":0},{\"id\":51,\"quiz_id\":9,\"question_text\":\"Unshuffled Q 4\",\"option_a\":\"A\",\"option_b\":\"B\",\"option_c\":\"C\",\"option_d\":\"D\",\"correct_option\":\"A\",\"explanation\":null,\"marks\":4,\"negative_marks\":0},{\"id\":52,\"quiz_id\":9,\"question_text\":\"Unshuffled Q 5\",\"option_a\":\"A\",\"option_b\":\"B\",\"option_c\":\"C\",\"option_d\":\"D\",\"correct_option\":\"A\",\"explanation\":null,\"marks\":4,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":0,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":0,\"tab_monitor_threshold\":3,\"enable_watermark\":0,\"enable_policy_notice\":0},\"question_order\":[48,49,50,51,52],\"option_orders\":{\"48\":[\"A\",\"B\",\"C\",\"D\"],\"49\":[\"A\",\"B\",\"C\",\"D\"],\"50\":[\"A\",\"B\",\"C\",\"D\"],\"51\":[\"A\",\"B\",\"C\",\"D\"],\"52\":[\"A\",\"B\",\"C\",\"D\"]}}', '[]', 7, '2026-10-29 18:35:50', '2026-10-29 18:35:50', '[48,49,50,51,52]', '{\"48\":[\"A\",\"B\",\"C\",\"D\"],\"49\":[\"A\",\"B\",\"C\",\"D\"],\"50\":[\"A\",\"B\",\"C\",\"D\"],\"51\":[\"A\",\"B\",\"C\",\"D\"],\"52\":[\"A\",\"B\",\"C\",\"D\"]}', '{\"one_question_per_page\":0,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":0,\"tab_monitor_threshold\":3,\"enable_watermark\":0,\"enable_policy_notice\":0}'),
(10, 7, 7, 'submitted', '2026-10-11 17:00:36', '2026-10-11 17:30:36', '{\"quiz\":{\"id\":7,\"college_id\":1,\"department_id\":1,\"category_id\":3,\"title\":\"CHASM\",\"description\":\"\",\"difficulty\":\"Medium\",\"class\":\"\",\"timer_minutes\":30,\"pass_percentage\":20,\"total_marks\":5,\"status\":\"active\",\"allow_student_review\":0,\"created_by\":2,\"duplicated_from_id\":null,\"created_at\":\"2026-09-13 15:34:15\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":0,\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":3,\"enable_watermark\":1,\"enable_policy_notice\":1},\"questions\":[{\"id\":23,\"quiz_id\":7,\"question_text\":\"Which type of CPU cache is typically the smallest and fastest?\",\"option_a\":\"L1 cache\",\"option_b\":\"L2 cache\",\"option_c\":\"L3 cache\",\"option_d\":\"L4 cache\",\"correct_option\":\"A\",\"explanation\":\"L1 cache is located closest to the processor core, has the smallest capacity, and operates at the highest speed.\",\"marks\":1,\"negative_marks\":0},{\"id\":24,\"quiz_id\":7,\"question_text\":\"In most modern operating systems, which statement best describes the relationship between a process and a thread?\",\"option_a\":\"A process can contain multiple threads\",\"option_b\":\"A thread can contain multiple processes\",\"option_c\":\"A process and a thread are synonymous\",\"option_d\":\"A thread is a hardware component\",\"correct_option\":\"A\",\"explanation\":\"A process provides an execution environment, and it can host one or more threads that share its resources.\",\"marks\":1,\"negative_marks\":0},{\"id\":25,\"quiz_id\":7,\"question_text\":\"Which RAID level provides both striping and parity, allowing for fault tolerance with a minimum of three disks?\",\"option_a\":\"RAID 0\",\"option_b\":\"RAID 1\",\"option_c\":\"RAID 5\",\"option_d\":\"RAID 10\",\"correct_option\":\"C\",\"explanation\":\"RAID 5 stripes data across disks and stores parity information, enabling recovery from a single disk failure.\",\"marks\":1,\"negative_marks\":0},{\"id\":26,\"quiz_id\":7,\"question_text\":\"In the Agile software development methodology, which artifact is used to visualize the work items that are to be completed in a sprint?\",\"option_a\":\"Burn-down chart\",\"option_b\":\"Gantt chart\",\"option_c\":\"Product backlog\",\"option_d\":\"Sprint backlog\",\"correct_option\":\"D\",\"explanation\":\"The sprint backlog lists the tasks selected from the product backlog for the current sprint.\",\"marks\":1,\"negative_marks\":0},{\"id\":27,\"quiz_id\":7,\"question_text\":\"What is the primary function of a GPU\'s shader core?\",\"option_a\":\"Execute general-purpose CPU instructions\",\"option_b\":\"Perform fixed-function rasterization only\",\"option_c\":\"Process programmable rendering tasks such as vertex and pixel transformations\",\"option_d\":\"Manage system memory allocation\",\"correct_option\":\"C\",\"explanation\":\"Shader cores run programmable shaders that handle vertex, geometry, and pixel processing for graphics rendering.\",\"marks\":1,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":3,\"enable_watermark\":1,\"enable_policy_notice\":1},\"question_order\":[23,24,25,26,27],\"option_orders\":{\"23\":[\"A\",\"B\",\"C\",\"D\"],\"24\":[\"A\",\"B\",\"C\",\"D\"],\"25\":[\"A\",\"B\",\"C\",\"D\"],\"26\":[\"A\",\"B\",\"C\",\"D\"],\"27\":[\"A\",\"B\",\"C\",\"D\"]}}', '[]', 8, '2026-10-29 18:36:23', '2026-10-29 18:36:23', '[23,24,25,26,27]', '{\"23\":[\"A\",\"B\",\"C\",\"D\"],\"24\":[\"A\",\"B\",\"C\",\"D\"],\"25\":[\"A\",\"B\",\"C\",\"D\"],\"26\":[\"A\",\"B\",\"C\",\"D\"],\"27\":[\"A\",\"B\",\"C\",\"D\"]}', '{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":3,\"enable_watermark\":1,\"enable_policy_notice\":1}'),
(11, 7, 9, 'in_progress', '2026-10-29 18:35:57', '2026-10-29 18:50:57', '{\"quiz\":{\"id\":9,\"college_id\":null,\"department_id\":null,\"category_id\":4,\"title\":\"DisabledExam 451d143d\",\"description\":\"Disabled Features Exam\",\"difficulty\":\"Easy\",\"class\":\"All\",\"timer_minutes\":15,\"pass_percentage\":50,\"total_marks\":40,\"status\":\"active\",\"allow_student_review\":1,\"created_by\":8,\"duplicated_from_id\":null,\"created_at\":\"2026-10-11 16:51:17\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":5,\"learning_enabled\":0,\"one_question_per_page\":0,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":0,\"tab_monitor_threshold\":3,\"enable_watermark\":0,\"enable_policy_notice\":0},\"questions\":[{\"id\":48,\"quiz_id\":9,\"question_text\":\"Unshuffled Q 1\",\"option_a\":\"A\",\"option_b\":\"B\",\"option_c\":\"C\",\"option_d\":\"D\",\"correct_option\":\"A\",\"explanation\":null,\"marks\":4,\"negative_marks\":0},{\"id\":49,\"quiz_id\":9,\"question_text\":\"Unshuffled Q 2\",\"option_a\":\"A\",\"option_b\":\"B\",\"option_c\":\"C\",\"option_d\":\"D\",\"correct_option\":\"A\",\"explanation\":null,\"marks\":4,\"negative_marks\":0},{\"id\":50,\"quiz_id\":9,\"question_text\":\"Unshuffled Q 3\",\"option_a\":\"A\",\"option_b\":\"B\",\"option_c\":\"C\",\"option_d\":\"D\",\"correct_option\":\"A\",\"explanation\":null,\"marks\":4,\"negative_marks\":0},{\"id\":51,\"quiz_id\":9,\"question_text\":\"Unshuffled Q 4\",\"option_a\":\"A\",\"option_b\":\"B\",\"option_c\":\"C\",\"option_d\":\"D\",\"correct_option\":\"A\",\"explanation\":null,\"marks\":4,\"negative_marks\":0},{\"id\":52,\"quiz_id\":9,\"question_text\":\"Unshuffled Q 5\",\"option_a\":\"A\",\"option_b\":\"B\",\"option_c\":\"C\",\"option_d\":\"D\",\"correct_option\":\"A\",\"explanation\":null,\"marks\":4,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":0,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":0,\"tab_monitor_threshold\":3,\"enable_watermark\":0,\"enable_policy_notice\":0},\"question_order\":[48,49,50,51,52],\"option_orders\":{\"48\":[\"A\",\"B\",\"C\",\"D\"],\"49\":[\"A\",\"B\",\"C\",\"D\"],\"50\":[\"A\",\"B\",\"C\",\"D\"],\"51\":[\"A\",\"B\",\"C\",\"D\"],\"52\":[\"A\",\"B\",\"C\",\"D\"]}}', '[]', NULL, NULL, '2026-10-29 18:36:18', '[48,49,50,51,52]', '{\"48\":[\"A\",\"B\",\"C\",\"D\"],\"49\":[\"A\",\"B\",\"C\",\"D\"],\"50\":[\"A\",\"B\",\"C\",\"D\"],\"51\":[\"A\",\"B\",\"C\",\"D\"],\"52\":[\"A\",\"B\",\"C\",\"D\"]}', '{\"one_question_per_page\":0,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":0,\"tab_monitor_threshold\":3,\"enable_watermark\":0,\"enable_policy_notice\":0}'),
(12, 7, 7, 'submitted', '2026-10-29 18:36:27', '2026-10-29 19:06:27', '{\"quiz\":{\"id\":7,\"college_id\":1,\"department_id\":1,\"category_id\":3,\"title\":\"CHASM\",\"description\":\"\",\"difficulty\":\"Medium\",\"class\":\"\",\"timer_minutes\":30,\"pass_percentage\":20,\"total_marks\":5,\"status\":\"active\",\"allow_student_review\":0,\"created_by\":2,\"duplicated_from_id\":null,\"created_at\":\"2026-09-13 15:34:15\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":0,\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":3,\"enable_watermark\":1,\"enable_policy_notice\":1},\"questions\":[{\"id\":23,\"quiz_id\":7,\"question_text\":\"Which type of CPU cache is typically the smallest and fastest?\",\"option_a\":\"L1 cache\",\"option_b\":\"L2 cache\",\"option_c\":\"L3 cache\",\"option_d\":\"L4 cache\",\"correct_option\":\"A\",\"explanation\":\"L1 cache is located closest to the processor core, has the smallest capacity, and operates at the highest speed.\",\"marks\":1,\"negative_marks\":0},{\"id\":24,\"quiz_id\":7,\"question_text\":\"In most modern operating systems, which statement best describes the relationship between a process and a thread?\",\"option_a\":\"A process can contain multiple threads\",\"option_b\":\"A thread can contain multiple processes\",\"option_c\":\"A process and a thread are synonymous\",\"option_d\":\"A thread is a hardware component\",\"correct_option\":\"A\",\"explanation\":\"A process provides an execution environment, and it can host one or more threads that share its resources.\",\"marks\":1,\"negative_marks\":0},{\"id\":25,\"quiz_id\":7,\"question_text\":\"Which RAID level provides both striping and parity, allowing for fault tolerance with a minimum of three disks?\",\"option_a\":\"RAID 0\",\"option_b\":\"RAID 1\",\"option_c\":\"RAID 5\",\"option_d\":\"RAID 10\",\"correct_option\":\"C\",\"explanation\":\"RAID 5 stripes data across disks and stores parity information, enabling recovery from a single disk failure.\",\"marks\":1,\"negative_marks\":0},{\"id\":26,\"quiz_id\":7,\"question_text\":\"In the Agile software development methodology, which artifact is used to visualize the work items that are to be completed in a sprint?\",\"option_a\":\"Burn-down chart\",\"option_b\":\"Gantt chart\",\"option_c\":\"Product backlog\",\"option_d\":\"Sprint backlog\",\"correct_option\":\"D\",\"explanation\":\"The sprint backlog lists the tasks selected from the product backlog for the current sprint.\",\"marks\":1,\"negative_marks\":0},{\"id\":27,\"quiz_id\":7,\"question_text\":\"What is the primary function of a GPU\'s shader core?\",\"option_a\":\"Execute general-purpose CPU instructions\",\"option_b\":\"Perform fixed-function rasterization only\",\"option_c\":\"Process programmable rendering tasks such as vertex and pixel transformations\",\"option_d\":\"Manage system memory allocation\",\"correct_option\":\"C\",\"explanation\":\"Shader cores run programmable shaders that handle vertex, geometry, and pixel processing for graphics rendering.\",\"marks\":1,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":3,\"enable_watermark\":1,\"enable_policy_notice\":1},\"question_order\":[23,24,25,26,27],\"option_orders\":{\"23\":[\"A\",\"B\",\"C\",\"D\"],\"24\":[\"A\",\"B\",\"C\",\"D\"],\"25\":[\"A\",\"B\",\"C\",\"D\"],\"26\":[\"A\",\"B\",\"C\",\"D\"],\"27\":[\"A\",\"B\",\"C\",\"D\"]}}', '{\"23\":\"A\",\"24\":\"A\",\"25\":\"B\",\"26\":\"B\",\"27\":\"A\"}', 9, '2026-10-29 18:40:02', '2026-10-29 18:40:02', '[23,24,25,26,27]', '{\"23\":[\"A\",\"B\",\"C\",\"D\"],\"24\":[\"A\",\"B\",\"C\",\"D\"],\"25\":[\"A\",\"B\",\"C\",\"D\"],\"26\":[\"A\",\"B\",\"C\",\"D\"],\"27\":[\"A\",\"B\",\"C\",\"D\"]}', '{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":3,\"enable_watermark\":1,\"enable_policy_notice\":1}'),
(13, 7, 7, 'in_progress', '2026-10-29 19:51:01', '2026-10-29 20:21:01', '{\"quiz\":{\"id\":7,\"college_id\":1,\"department_id\":1,\"category_id\":3,\"title\":\"CHASM\",\"description\":\"\",\"difficulty\":\"Medium\",\"class\":\"\",\"timer_minutes\":30,\"pass_percentage\":20,\"total_marks\":5,\"status\":\"active\",\"allow_student_review\":0,\"created_by\":2,\"duplicated_from_id\":null,\"created_at\":\"2026-09-13 15:34:15\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":0,\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":3,\"enable_watermark\":1,\"enable_policy_notice\":1},\"questions\":[{\"id\":23,\"quiz_id\":7,\"question_text\":\"Which type of CPU cache is typically the smallest and fastest?\",\"option_a\":\"L1 cache\",\"option_b\":\"L2 cache\",\"option_c\":\"L3 cache\",\"option_d\":\"L4 cache\",\"correct_option\":\"A\",\"explanation\":\"L1 cache is located closest to the processor core, has the smallest capacity, and operates at the highest speed.\",\"marks\":1,\"negative_marks\":0},{\"id\":24,\"quiz_id\":7,\"question_text\":\"In most modern operating systems, which statement best describes the relationship between a process and a thread?\",\"option_a\":\"A process can contain multiple threads\",\"option_b\":\"A thread can contain multiple processes\",\"option_c\":\"A process and a thread are synonymous\",\"option_d\":\"A thread is a hardware component\",\"correct_option\":\"A\",\"explanation\":\"A process provides an execution environment, and it can host one or more threads that share its resources.\",\"marks\":1,\"negative_marks\":0},{\"id\":25,\"quiz_id\":7,\"question_text\":\"Which RAID level provides both striping and parity, allowing for fault tolerance with a minimum of three disks?\",\"option_a\":\"RAID 0\",\"option_b\":\"RAID 1\",\"option_c\":\"RAID 5\",\"option_d\":\"RAID 10\",\"correct_option\":\"C\",\"explanation\":\"RAID 5 stripes data across disks and stores parity information, enabling recovery from a single disk failure.\",\"marks\":1,\"negative_marks\":0},{\"id\":26,\"quiz_id\":7,\"question_text\":\"In the Agile software development methodology, which artifact is used to visualize the work items that are to be completed in a sprint?\",\"option_a\":\"Burn-down chart\",\"option_b\":\"Gantt chart\",\"option_c\":\"Product backlog\",\"option_d\":\"Sprint backlog\",\"correct_option\":\"D\",\"explanation\":\"The sprint backlog lists the tasks selected from the product backlog for the current sprint.\",\"marks\":1,\"negative_marks\":0},{\"id\":27,\"quiz_id\":7,\"question_text\":\"What is the primary function of a GPU\'s shader core?\",\"option_a\":\"Execute general-purpose CPU instructions\",\"option_b\":\"Perform fixed-function rasterization only\",\"option_c\":\"Process programmable rendering tasks such as vertex and pixel transformations\",\"option_d\":\"Manage system memory allocation\",\"correct_option\":\"C\",\"explanation\":\"Shader cores run programmable shaders that handle vertex, geometry, and pixel processing for graphics rendering.\",\"marks\":1,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":3,\"enable_watermark\":1,\"enable_policy_notice\":1},\"question_order\":[23,24,25,26,27],\"option_orders\":{\"23\":[\"A\",\"B\",\"C\",\"D\"],\"24\":[\"A\",\"B\",\"C\",\"D\"],\"25\":[\"A\",\"B\",\"C\",\"D\"],\"26\":[\"A\",\"B\",\"C\",\"D\"],\"27\":[\"A\",\"B\",\"C\",\"D\"]}}', '[]', NULL, NULL, '2026-10-29 19:53:21', '[23,24,25,26,27]', '{\"23\":[\"A\",\"B\",\"C\",\"D\"],\"24\":[\"A\",\"B\",\"C\",\"D\"],\"25\":[\"A\",\"B\",\"C\",\"D\"],\"26\":[\"A\",\"B\",\"C\",\"D\"],\"27\":[\"A\",\"B\",\"C\",\"D\"]}', '{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":3,\"enable_watermark\":1,\"enable_policy_notice\":1}'),
(18, 5, 11, 'submitted', '2026-11-04 22:09:34', '2026-11-04 22:39:34', '{\"quiz\":{\"id\":11,\"college_id\":1,\"department_id\":1,\"category_id\":5,\"title\":\"Software Testing\",\"description\":\"\",\"difficulty\":\"Hard\",\"class\":\"Sem 1\",\"timer_minutes\":30,\"pass_percentage\":40,\"total_marks\":15,\"status\":\"active\",\"allow_student_review\":0,\"created_by\":5,\"duplicated_from_id\":null,\"created_at\":\"2026-10-30 15:24:09\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":0,\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":1,\"enable_watermark\":1,\"enable_policy_notice\":1},\"questions\":[{\"id\":58,\"quiz_id\":11,\"question_text\":\"In statistical hypothesis testing for software reliability, which method is appropriate to compare failure rates of two versions given censored failure time data?\",\"option_a\":\"Paired t-test\",\"option_b\":\"Log-rank test\",\"option_c\":\"Chi-square test\",\"option_d\":\"ANOVA\",\"correct_option\":\"B\",\"explanation\":\"The log-rank test handles right\\u2011censored time\\u2011to\\u2011failure data and compares survival (failure) curves.\",\"marks\":3,\"negative_marks\":0},{\"id\":59,\"quiz_id\":11,\"question_text\":\"In test case prioritization using fault\\u2011exposing potential, which metric combines historical failure frequency and execution cost?\",\"option_a\":\"Fault\\u2011Detection Rate\",\"option_b\":\"Cost\\u2011Adjusted Fault Density\",\"option_c\":\"Expected Fault Detection (EFD)\",\"option_d\":\"Normalized Test Effectiveness\",\"correct_option\":\"C\",\"explanation\":\"EFD weights the likelihood of detecting a fault (historical frequency) by the test\'s execution cost.\",\"marks\":3,\"negative_marks\":0},{\"id\":60,\"quiz_id\":11,\"question_text\":\"Regarding mutation testing, which statement about the \\\"weak mutation\\\" criterion is FALSE?\",\"option_a\":\"It requires the mutant to be executed and cause a state change\",\"option_b\":\"It does not require the mutant\'s output to differ from the original program\",\"option_c\":\"It can be approximated using selective mutation operators\",\"option_d\":\"It is stronger than strong mutation\",\"correct_option\":\"D\",\"explanation\":\"Weak mutation is weaker than strong mutation; it only needs a state change, not an observable output difference.\",\"marks\":3,\"negative_marks\":0},{\"id\":61,\"quiz_id\":11,\"question_text\":\"In model\\u2011based testing, the coverage metric \\\"transition pair coverage\\\" ensures which of the following?\",\"option_a\":\"Every state is visited at least once\",\"option_b\":\"Every transition is executed at least once\",\"option_c\":\"Every ordered pair of adjacent transitions is exercised\",\"option_d\":\"Every possible path of length three is exercised\",\"correct_option\":\"C\",\"explanation\":\"Transition pair coverage requires each consecutive pair of transitions (i.e., two\\u2011step sequences) to be traversed.\",\"marks\":3,\"negative_marks\":0},{\"id\":62,\"quiz_id\":11,\"question_text\":\"When applying the ISO\\/IEC 29119 test process, which activity directly follows test planning?\",\"option_a\":\"Test design\",\"option_b\":\"Test implementation\",\"option_c\":\"Test execution\",\"option_d\":\"Test closure\",\"correct_option\":\"A\",\"explanation\":\"The standard specifies that after test planning, the next phase is test design.\",\"marks\":3,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"tab_monitor_threshold\":1},\"question_order\":[58,59,60,61,62],\"option_orders\":{\"58\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"59\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"60\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"61\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"62\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"]}}', '{\"58\":\"option_d\",\"62\":\"option_a\",\"61\":\"option_a\",\"59\":\"option_a\",\"60\":\"option_b\"}', 13, '2026-11-04 23:52:15', '2026-11-04 23:52:15', '[58,59,60,61,62]', '{\"58\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"59\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"60\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"61\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"62\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"]}', '{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"tab_monitor_threshold\":1}'),
(19, 5, 11, 'submitted', '2026-11-04 23:52:21', '2026-11-05 00:22:21', '{\"quiz\":{\"id\":11,\"college_id\":1,\"department_id\":1,\"category_id\":5,\"title\":\"Software Testing\",\"description\":\"\",\"difficulty\":\"Hard\",\"class\":\"Sem 1\",\"timer_minutes\":30,\"pass_percentage\":40,\"total_marks\":15,\"status\":\"active\",\"allow_student_review\":0,\"created_by\":5,\"duplicated_from_id\":null,\"created_at\":\"2026-10-30 15:24:09\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":0,\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":1,\"enable_watermark\":1,\"enable_policy_notice\":1},\"questions\":[{\"id\":58,\"quiz_id\":11,\"question_text\":\"In statistical hypothesis testing for software reliability, which method is appropriate to compare failure rates of two versions given censored failure time data?\",\"option_a\":\"Paired t-test\",\"option_b\":\"Log-rank test\",\"option_c\":\"Chi-square test\",\"option_d\":\"ANOVA\",\"correct_option\":\"B\",\"explanation\":\"The log-rank test handles right\\u2011censored time\\u2011to\\u2011failure data and compares survival (failure) curves.\",\"marks\":3,\"negative_marks\":0},{\"id\":59,\"quiz_id\":11,\"question_text\":\"In test case prioritization using fault\\u2011exposing potential, which metric combines historical failure frequency and execution cost?\",\"option_a\":\"Fault\\u2011Detection Rate\",\"option_b\":\"Cost\\u2011Adjusted Fault Density\",\"option_c\":\"Expected Fault Detection (EFD)\",\"option_d\":\"Normalized Test Effectiveness\",\"correct_option\":\"C\",\"explanation\":\"EFD weights the likelihood of detecting a fault (historical frequency) by the test\'s execution cost.\",\"marks\":3,\"negative_marks\":0},{\"id\":60,\"quiz_id\":11,\"question_text\":\"Regarding mutation testing, which statement about the \\\"weak mutation\\\" criterion is FALSE?\",\"option_a\":\"It requires the mutant to be executed and cause a state change\",\"option_b\":\"It does not require the mutant\'s output to differ from the original program\",\"option_c\":\"It can be approximated using selective mutation operators\",\"option_d\":\"It is stronger than strong mutation\",\"correct_option\":\"D\",\"explanation\":\"Weak mutation is weaker than strong mutation; it only needs a state change, not an observable output difference.\",\"marks\":3,\"negative_marks\":0},{\"id\":61,\"quiz_id\":11,\"question_text\":\"In model\\u2011based testing, the coverage metric \\\"transition pair coverage\\\" ensures which of the following?\",\"option_a\":\"Every state is visited at least once\",\"option_b\":\"Every transition is executed at least once\",\"option_c\":\"Every ordered pair of adjacent transitions is exercised\",\"option_d\":\"Every possible path of length three is exercised\",\"correct_option\":\"C\",\"explanation\":\"Transition pair coverage requires each consecutive pair of transitions (i.e., two\\u2011step sequences) to be traversed.\",\"marks\":3,\"negative_marks\":0},{\"id\":62,\"quiz_id\":11,\"question_text\":\"When applying the ISO\\/IEC 29119 test process, which activity directly follows test planning?\",\"option_a\":\"Test design\",\"option_b\":\"Test implementation\",\"option_c\":\"Test execution\",\"option_d\":\"Test closure\",\"correct_option\":\"A\",\"explanation\":\"The standard specifies that after test planning, the next phase is test design.\",\"marks\":3,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"tab_monitor_threshold\":1},\"question_order\":[58,59,60,61,62],\"option_orders\":{\"58\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"59\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"60\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"61\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"62\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"]}}', '[]', 26, '2026-12-12 11:35:37', '2026-12-12 11:35:37', '[58,59,60,61,62]', '{\"58\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"59\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"60\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"61\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"62\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"]}', '{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"tab_monitor_threshold\":1}');
INSERT INTO `quiz_attempts` (`id`, `user_id`, `quiz_id`, `status`, `started_at`, `deadline`, `snapshot_json`, `answers_json`, `result_id`, `submitted_at`, `updated_at`, `question_order`, `option_orders`, `security_settings`) VALUES
(20, 5, 11, 'submitted', '2026-12-12 11:35:49', '2026-12-12 12:05:49', '{\"quiz\":{\"id\":11,\"college_id\":1,\"department_id\":1,\"session_id\":null,\"category_id\":5,\"title\":\"Software Testing\",\"description\":\"\",\"difficulty\":\"Hard\",\"class\":\"Sem 1\",\"timer_minutes\":30,\"pass_percentage\":40,\"total_marks\":15,\"status\":\"active\",\"allow_student_review\":1,\"created_by\":5,\"duplicated_from_id\":null,\"created_at\":\"2026-10-30 15:24:09\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":0,\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0},\"questions\":[{\"id\":58,\"quiz_id\":11,\"question_text\":\"In statistical hypothesis testing for software reliability, which method is appropriate to compare failure rates of two versions given censored failure time data?\",\"option_a\":\"Paired t-test\",\"option_b\":\"Log-rank test\",\"option_c\":\"Chi-square test\",\"option_d\":\"ANOVA\",\"correct_option\":\"B\",\"explanation\":\"The log-rank test handles right\\u2011censored time\\u2011to\\u2011failure data and compares survival (failure) curves.\",\"marks\":3,\"negative_marks\":0},{\"id\":59,\"quiz_id\":11,\"question_text\":\"In test case prioritization using fault\\u2011exposing potential, which metric combines historical failure frequency and execution cost?\",\"option_a\":\"Fault\\u2011Detection Rate\",\"option_b\":\"Cost\\u2011Adjusted Fault Density\",\"option_c\":\"Expected Fault Detection (EFD)\",\"option_d\":\"Normalized Test Effectiveness\",\"correct_option\":\"C\",\"explanation\":\"EFD weights the likelihood of detecting a fault (historical frequency) by the test\'s execution cost.\",\"marks\":3,\"negative_marks\":0},{\"id\":60,\"quiz_id\":11,\"question_text\":\"Regarding mutation testing, which statement about the \\\"weak mutation\\\" criterion is FALSE?\",\"option_a\":\"It requires the mutant to be executed and cause a state change\",\"option_b\":\"It does not require the mutant\'s output to differ from the original program\",\"option_c\":\"It can be approximated using selective mutation operators\",\"option_d\":\"It is stronger than strong mutation\",\"correct_option\":\"D\",\"explanation\":\"Weak mutation is weaker than strong mutation; it only needs a state change, not an observable output difference.\",\"marks\":3,\"negative_marks\":0},{\"id\":61,\"quiz_id\":11,\"question_text\":\"In model\\u2011based testing, the coverage metric \\\"transition pair coverage\\\" ensures which of the following?\",\"option_a\":\"Every state is visited at least once\",\"option_b\":\"Every transition is executed at least once\",\"option_c\":\"Every ordered pair of adjacent transitions is exercised\",\"option_d\":\"Every possible path of length three is exercised\",\"correct_option\":\"C\",\"explanation\":\"Transition pair coverage requires each consecutive pair of transitions (i.e., two\\u2011step sequences) to be traversed.\",\"marks\":3,\"negative_marks\":0},{\"id\":62,\"quiz_id\":11,\"question_text\":\"When applying the ISO\\/IEC 29119 test process, which activity directly follows test planning?\",\"option_a\":\"Test design\",\"option_b\":\"Test implementation\",\"option_c\":\"Test execution\",\"option_d\":\"Test closure\",\"correct_option\":\"A\",\"explanation\":\"The standard specifies that after test planning, the next phase is test design.\",\"marks\":3,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0,\"tab_monitor_threshold\":1},\"question_order\":[58,59,60,61,62],\"option_orders\":{\"58\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"59\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"60\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"61\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"62\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"]}}', '[]', 27, '2026-12-12 11:35:59', '2026-12-12 11:35:59', '[58,59,60,61,62]', '{\"58\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"59\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"60\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"61\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"62\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"]}', '{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0,\"tab_monitor_threshold\":1}'),
(21, 5, 11, 'submitted', '2026-12-12 11:36:06', '2026-12-12 12:06:06', '{\"quiz\":{\"id\":11,\"college_id\":1,\"department_id\":1,\"session_id\":null,\"category_id\":5,\"title\":\"Software Testing\",\"description\":\"\",\"difficulty\":\"Hard\",\"class\":\"Sem 1\",\"timer_minutes\":30,\"pass_percentage\":40,\"total_marks\":15,\"status\":\"active\",\"allow_student_review\":1,\"created_by\":5,\"duplicated_from_id\":null,\"created_at\":\"2026-10-30 15:24:09\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":0,\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0},\"questions\":[{\"id\":58,\"quiz_id\":11,\"question_text\":\"In statistical hypothesis testing for software reliability, which method is appropriate to compare failure rates of two versions given censored failure time data?\",\"option_a\":\"Paired t-test\",\"option_b\":\"Log-rank test\",\"option_c\":\"Chi-square test\",\"option_d\":\"ANOVA\",\"correct_option\":\"B\",\"explanation\":\"The log-rank test handles right\\u2011censored time\\u2011to\\u2011failure data and compares survival (failure) curves.\",\"marks\":3,\"negative_marks\":0},{\"id\":59,\"quiz_id\":11,\"question_text\":\"In test case prioritization using fault\\u2011exposing potential, which metric combines historical failure frequency and execution cost?\",\"option_a\":\"Fault\\u2011Detection Rate\",\"option_b\":\"Cost\\u2011Adjusted Fault Density\",\"option_c\":\"Expected Fault Detection (EFD)\",\"option_d\":\"Normalized Test Effectiveness\",\"correct_option\":\"C\",\"explanation\":\"EFD weights the likelihood of detecting a fault (historical frequency) by the test\'s execution cost.\",\"marks\":3,\"negative_marks\":0},{\"id\":60,\"quiz_id\":11,\"question_text\":\"Regarding mutation testing, which statement about the \\\"weak mutation\\\" criterion is FALSE?\",\"option_a\":\"It requires the mutant to be executed and cause a state change\",\"option_b\":\"It does not require the mutant\'s output to differ from the original program\",\"option_c\":\"It can be approximated using selective mutation operators\",\"option_d\":\"It is stronger than strong mutation\",\"correct_option\":\"D\",\"explanation\":\"Weak mutation is weaker than strong mutation; it only needs a state change, not an observable output difference.\",\"marks\":3,\"negative_marks\":0},{\"id\":61,\"quiz_id\":11,\"question_text\":\"In model\\u2011based testing, the coverage metric \\\"transition pair coverage\\\" ensures which of the following?\",\"option_a\":\"Every state is visited at least once\",\"option_b\":\"Every transition is executed at least once\",\"option_c\":\"Every ordered pair of adjacent transitions is exercised\",\"option_d\":\"Every possible path of length three is exercised\",\"correct_option\":\"C\",\"explanation\":\"Transition pair coverage requires each consecutive pair of transitions (i.e., two\\u2011step sequences) to be traversed.\",\"marks\":3,\"negative_marks\":0},{\"id\":62,\"quiz_id\":11,\"question_text\":\"When applying the ISO\\/IEC 29119 test process, which activity directly follows test planning?\",\"option_a\":\"Test design\",\"option_b\":\"Test implementation\",\"option_c\":\"Test execution\",\"option_d\":\"Test closure\",\"correct_option\":\"A\",\"explanation\":\"The standard specifies that after test planning, the next phase is test design.\",\"marks\":3,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0,\"tab_monitor_threshold\":1},\"question_order\":[58,59,60,61,62],\"option_orders\":{\"58\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"59\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"60\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"61\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"62\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"]}}', '{\"58\":\"option_a\"}', 28, '2026-12-12 11:36:38', '2026-12-12 11:36:38', '[58,59,60,61,62]', '{\"58\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"59\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"60\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"61\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"62\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"]}', '{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0,\"tab_monitor_threshold\":1}'),
(22, 5, 11, 'submitted', '2026-12-12 11:41:14', '2026-12-12 12:11:14', '{\"quiz\":{\"id\":11,\"college_id\":1,\"department_id\":1,\"session_id\":null,\"category_id\":5,\"title\":\"Software Testing\",\"description\":\"\",\"difficulty\":\"Hard\",\"class\":\"Sem 1\",\"timer_minutes\":30,\"pass_percentage\":40,\"total_marks\":15,\"status\":\"active\",\"allow_student_review\":1,\"created_by\":5,\"duplicated_from_id\":null,\"created_at\":\"2026-10-30 15:24:09\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":0,\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0,\"require_screen_share\":1},\"questions\":[{\"id\":58,\"quiz_id\":11,\"question_text\":\"In statistical hypothesis testing for software reliability, which method is appropriate to compare failure rates of two versions given censored failure time data?\",\"option_a\":\"Paired t-test\",\"option_b\":\"Log-rank test\",\"option_c\":\"Chi-square test\",\"option_d\":\"ANOVA\",\"correct_option\":\"B\",\"explanation\":\"The log-rank test handles right\\u2011censored time\\u2011to\\u2011failure data and compares survival (failure) curves.\",\"marks\":3,\"negative_marks\":0},{\"id\":59,\"quiz_id\":11,\"question_text\":\"In test case prioritization using fault\\u2011exposing potential, which metric combines historical failure frequency and execution cost?\",\"option_a\":\"Fault\\u2011Detection Rate\",\"option_b\":\"Cost\\u2011Adjusted Fault Density\",\"option_c\":\"Expected Fault Detection (EFD)\",\"option_d\":\"Normalized Test Effectiveness\",\"correct_option\":\"C\",\"explanation\":\"EFD weights the likelihood of detecting a fault (historical frequency) by the test\'s execution cost.\",\"marks\":3,\"negative_marks\":0},{\"id\":60,\"quiz_id\":11,\"question_text\":\"Regarding mutation testing, which statement about the \\\"weak mutation\\\" criterion is FALSE?\",\"option_a\":\"It requires the mutant to be executed and cause a state change\",\"option_b\":\"It does not require the mutant\'s output to differ from the original program\",\"option_c\":\"It can be approximated using selective mutation operators\",\"option_d\":\"It is stronger than strong mutation\",\"correct_option\":\"D\",\"explanation\":\"Weak mutation is weaker than strong mutation; it only needs a state change, not an observable output difference.\",\"marks\":3,\"negative_marks\":0},{\"id\":61,\"quiz_id\":11,\"question_text\":\"In model\\u2011based testing, the coverage metric \\\"transition pair coverage\\\" ensures which of the following?\",\"option_a\":\"Every state is visited at least once\",\"option_b\":\"Every transition is executed at least once\",\"option_c\":\"Every ordered pair of adjacent transitions is exercised\",\"option_d\":\"Every possible path of length three is exercised\",\"correct_option\":\"C\",\"explanation\":\"Transition pair coverage requires each consecutive pair of transitions (i.e., two\\u2011step sequences) to be traversed.\",\"marks\":3,\"negative_marks\":0},{\"id\":62,\"quiz_id\":11,\"question_text\":\"When applying the ISO\\/IEC 29119 test process, which activity directly follows test planning?\",\"option_a\":\"Test design\",\"option_b\":\"Test implementation\",\"option_c\":\"Test execution\",\"option_d\":\"Test closure\",\"correct_option\":\"A\",\"explanation\":\"The standard specifies that after test planning, the next phase is test design.\",\"marks\":3,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0,\"require_screen_share\":1,\"tab_monitor_threshold\":1},\"question_order\":[58,59,60,61,62],\"option_orders\":{\"58\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"59\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"60\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"61\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"62\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"]}}', '[]', 29, '2026-12-12 11:41:29', '2026-12-12 11:41:29', '[58,59,60,61,62]', '{\"58\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"59\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"60\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"61\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"62\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"]}', '{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0,\"require_screen_share\":1,\"tab_monitor_threshold\":1}'),
(23, 5, 11, 'submitted', '2026-12-12 11:41:38', '2026-12-12 12:11:38', '{\"quiz\":{\"id\":11,\"college_id\":1,\"department_id\":1,\"session_id\":null,\"category_id\":5,\"title\":\"Software Testing\",\"description\":\"\",\"difficulty\":\"Hard\",\"class\":\"Sem 1\",\"timer_minutes\":30,\"pass_percentage\":40,\"total_marks\":15,\"status\":\"active\",\"allow_student_review\":1,\"created_by\":5,\"duplicated_from_id\":null,\"created_at\":\"2026-10-30 15:24:09\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":0,\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0,\"require_screen_share\":1},\"questions\":[{\"id\":58,\"quiz_id\":11,\"question_text\":\"In statistical hypothesis testing for software reliability, which method is appropriate to compare failure rates of two versions given censored failure time data?\",\"option_a\":\"Paired t-test\",\"option_b\":\"Log-rank test\",\"option_c\":\"Chi-square test\",\"option_d\":\"ANOVA\",\"correct_option\":\"B\",\"explanation\":\"The log-rank test handles right\\u2011censored time\\u2011to\\u2011failure data and compares survival (failure) curves.\",\"marks\":3,\"negative_marks\":0},{\"id\":59,\"quiz_id\":11,\"question_text\":\"In test case prioritization using fault\\u2011exposing potential, which metric combines historical failure frequency and execution cost?\",\"option_a\":\"Fault\\u2011Detection Rate\",\"option_b\":\"Cost\\u2011Adjusted Fault Density\",\"option_c\":\"Expected Fault Detection (EFD)\",\"option_d\":\"Normalized Test Effectiveness\",\"correct_option\":\"C\",\"explanation\":\"EFD weights the likelihood of detecting a fault (historical frequency) by the test\'s execution cost.\",\"marks\":3,\"negative_marks\":0},{\"id\":60,\"quiz_id\":11,\"question_text\":\"Regarding mutation testing, which statement about the \\\"weak mutation\\\" criterion is FALSE?\",\"option_a\":\"It requires the mutant to be executed and cause a state change\",\"option_b\":\"It does not require the mutant\'s output to differ from the original program\",\"option_c\":\"It can be approximated using selective mutation operators\",\"option_d\":\"It is stronger than strong mutation\",\"correct_option\":\"D\",\"explanation\":\"Weak mutation is weaker than strong mutation; it only needs a state change, not an observable output difference.\",\"marks\":3,\"negative_marks\":0},{\"id\":61,\"quiz_id\":11,\"question_text\":\"In model\\u2011based testing, the coverage metric \\\"transition pair coverage\\\" ensures which of the following?\",\"option_a\":\"Every state is visited at least once\",\"option_b\":\"Every transition is executed at least once\",\"option_c\":\"Every ordered pair of adjacent transitions is exercised\",\"option_d\":\"Every possible path of length three is exercised\",\"correct_option\":\"C\",\"explanation\":\"Transition pair coverage requires each consecutive pair of transitions (i.e., two\\u2011step sequences) to be traversed.\",\"marks\":3,\"negative_marks\":0},{\"id\":62,\"quiz_id\":11,\"question_text\":\"When applying the ISO\\/IEC 29119 test process, which activity directly follows test planning?\",\"option_a\":\"Test design\",\"option_b\":\"Test implementation\",\"option_c\":\"Test execution\",\"option_d\":\"Test closure\",\"correct_option\":\"A\",\"explanation\":\"The standard specifies that after test planning, the next phase is test design.\",\"marks\":3,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0,\"require_screen_share\":1,\"tab_monitor_threshold\":1},\"question_order\":[58,59,60,61,62],\"option_orders\":{\"58\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"59\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"60\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"61\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"62\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"]}}', '[]', 30, '2026-12-12 11:41:49', '2026-12-12 11:41:49', '[58,59,60,61,62]', '{\"58\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"59\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"60\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"61\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"62\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"]}', '{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0,\"require_screen_share\":1,\"tab_monitor_threshold\":1}'),
(24, 5, 11, 'submitted', '2026-12-12 11:42:51', '2026-12-12 12:12:51', '{\"quiz\":{\"id\":11,\"college_id\":1,\"department_id\":1,\"session_id\":null,\"category_id\":5,\"title\":\"Software Testing\",\"description\":\"\",\"difficulty\":\"Hard\",\"class\":\"Sem 1\",\"timer_minutes\":30,\"pass_percentage\":40,\"total_marks\":15,\"status\":\"active\",\"allow_student_review\":1,\"created_by\":5,\"duplicated_from_id\":null,\"created_at\":\"2026-10-30 15:24:09\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":0,\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0,\"require_screen_share\":1},\"questions\":[{\"id\":58,\"quiz_id\":11,\"question_text\":\"In statistical hypothesis testing for software reliability, which method is appropriate to compare failure rates of two versions given censored failure time data?\",\"option_a\":\"Paired t-test\",\"option_b\":\"Log-rank test\",\"option_c\":\"Chi-square test\",\"option_d\":\"ANOVA\",\"correct_option\":\"B\",\"explanation\":\"The log-rank test handles right\\u2011censored time\\u2011to\\u2011failure data and compares survival (failure) curves.\",\"marks\":3,\"negative_marks\":0},{\"id\":59,\"quiz_id\":11,\"question_text\":\"In test case prioritization using fault\\u2011exposing potential, which metric combines historical failure frequency and execution cost?\",\"option_a\":\"Fault\\u2011Detection Rate\",\"option_b\":\"Cost\\u2011Adjusted Fault Density\",\"option_c\":\"Expected Fault Detection (EFD)\",\"option_d\":\"Normalized Test Effectiveness\",\"correct_option\":\"C\",\"explanation\":\"EFD weights the likelihood of detecting a fault (historical frequency) by the test\'s execution cost.\",\"marks\":3,\"negative_marks\":0},{\"id\":60,\"quiz_id\":11,\"question_text\":\"Regarding mutation testing, which statement about the \\\"weak mutation\\\" criterion is FALSE?\",\"option_a\":\"It requires the mutant to be executed and cause a state change\",\"option_b\":\"It does not require the mutant\'s output to differ from the original program\",\"option_c\":\"It can be approximated using selective mutation operators\",\"option_d\":\"It is stronger than strong mutation\",\"correct_option\":\"D\",\"explanation\":\"Weak mutation is weaker than strong mutation; it only needs a state change, not an observable output difference.\",\"marks\":3,\"negative_marks\":0},{\"id\":61,\"quiz_id\":11,\"question_text\":\"In model\\u2011based testing, the coverage metric \\\"transition pair coverage\\\" ensures which of the following?\",\"option_a\":\"Every state is visited at least once\",\"option_b\":\"Every transition is executed at least once\",\"option_c\":\"Every ordered pair of adjacent transitions is exercised\",\"option_d\":\"Every possible path of length three is exercised\",\"correct_option\":\"C\",\"explanation\":\"Transition pair coverage requires each consecutive pair of transitions (i.e., two\\u2011step sequences) to be traversed.\",\"marks\":3,\"negative_marks\":0},{\"id\":62,\"quiz_id\":11,\"question_text\":\"When applying the ISO\\/IEC 29119 test process, which activity directly follows test planning?\",\"option_a\":\"Test design\",\"option_b\":\"Test implementation\",\"option_c\":\"Test execution\",\"option_d\":\"Test closure\",\"correct_option\":\"A\",\"explanation\":\"The standard specifies that after test planning, the next phase is test design.\",\"marks\":3,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0,\"require_screen_share\":1,\"tab_monitor_threshold\":1},\"question_order\":[58,59,60,61,62],\"option_orders\":{\"58\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"59\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"60\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"61\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"62\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"]}}', '[]', 31, '2026-12-12 11:42:58', '2026-12-12 11:42:58', '[58,59,60,61,62]', '{\"58\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"59\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"60\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"61\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"62\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"]}', '{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0,\"require_screen_share\":1,\"tab_monitor_threshold\":1}'),
(25, 5, 11, 'submitted', '2026-12-12 11:43:13', '2026-12-12 12:13:13', '{\"quiz\":{\"id\":11,\"college_id\":1,\"department_id\":1,\"session_id\":null,\"category_id\":5,\"title\":\"Software Testing\",\"description\":\"\",\"difficulty\":\"Hard\",\"class\":\"Sem 1\",\"timer_minutes\":30,\"pass_percentage\":40,\"total_marks\":15,\"status\":\"active\",\"allow_student_review\":1,\"created_by\":5,\"duplicated_from_id\":null,\"created_at\":\"2026-10-30 15:24:09\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":0,\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0,\"require_screen_share\":1},\"questions\":[{\"id\":58,\"quiz_id\":11,\"question_text\":\"In statistical hypothesis testing for software reliability, which method is appropriate to compare failure rates of two versions given censored failure time data?\",\"option_a\":\"Paired t-test\",\"option_b\":\"Log-rank test\",\"option_c\":\"Chi-square test\",\"option_d\":\"ANOVA\",\"correct_option\":\"B\",\"explanation\":\"The log-rank test handles right\\u2011censored time\\u2011to\\u2011failure data and compares survival (failure) curves.\",\"marks\":3,\"negative_marks\":0},{\"id\":59,\"quiz_id\":11,\"question_text\":\"In test case prioritization using fault\\u2011exposing potential, which metric combines historical failure frequency and execution cost?\",\"option_a\":\"Fault\\u2011Detection Rate\",\"option_b\":\"Cost\\u2011Adjusted Fault Density\",\"option_c\":\"Expected Fault Detection (EFD)\",\"option_d\":\"Normalized Test Effectiveness\",\"correct_option\":\"C\",\"explanation\":\"EFD weights the likelihood of detecting a fault (historical frequency) by the test\'s execution cost.\",\"marks\":3,\"negative_marks\":0},{\"id\":60,\"quiz_id\":11,\"question_text\":\"Regarding mutation testing, which statement about the \\\"weak mutation\\\" criterion is FALSE?\",\"option_a\":\"It requires the mutant to be executed and cause a state change\",\"option_b\":\"It does not require the mutant\'s output to differ from the original program\",\"option_c\":\"It can be approximated using selective mutation operators\",\"option_d\":\"It is stronger than strong mutation\",\"correct_option\":\"D\",\"explanation\":\"Weak mutation is weaker than strong mutation; it only needs a state change, not an observable output difference.\",\"marks\":3,\"negative_marks\":0},{\"id\":61,\"quiz_id\":11,\"question_text\":\"In model\\u2011based testing, the coverage metric \\\"transition pair coverage\\\" ensures which of the following?\",\"option_a\":\"Every state is visited at least once\",\"option_b\":\"Every transition is executed at least once\",\"option_c\":\"Every ordered pair of adjacent transitions is exercised\",\"option_d\":\"Every possible path of length three is exercised\",\"correct_option\":\"C\",\"explanation\":\"Transition pair coverage requires each consecutive pair of transitions (i.e., two\\u2011step sequences) to be traversed.\",\"marks\":3,\"negative_marks\":0},{\"id\":62,\"quiz_id\":11,\"question_text\":\"When applying the ISO\\/IEC 29119 test process, which activity directly follows test planning?\",\"option_a\":\"Test design\",\"option_b\":\"Test implementation\",\"option_c\":\"Test execution\",\"option_d\":\"Test closure\",\"correct_option\":\"A\",\"explanation\":\"The standard specifies that after test planning, the next phase is test design.\",\"marks\":3,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0,\"require_screen_share\":1,\"tab_monitor_threshold\":1},\"question_order\":[58,59,60,61,62],\"option_orders\":{\"58\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"59\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"60\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"61\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"62\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"]}}', '{\"58\":\"option_a\"}', 32, '2026-12-12 11:43:29', '2026-12-12 11:43:29', '[58,59,60,61,62]', '{\"58\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"59\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"60\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"61\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"62\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"]}', '{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":0,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0,\"require_screen_share\":1,\"tab_monitor_threshold\":1}'),
(26, 5, 20, 'submitted', '2026-12-12 11:52:10', '2026-12-12 11:57:10', '{\"quiz\":{\"id\":20,\"college_id\":1,\"department_id\":1,\"session_id\":null,\"category_id\":5,\"title\":\"Genaral Konowldege\",\"description\":\"\",\"difficulty\":\"Easy\",\"class\":\"Sem 1\",\"timer_minutes\":5,\"pass_percentage\":40,\"total_marks\":10,\"status\":\"active\",\"allow_student_review\":0,\"created_by\":15,\"duplicated_from_id\":null,\"created_at\":\"2026-12-12 11:46:29\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":0,\"one_question_per_page\":1,\"randomize_questions\":1,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":3,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":1,\"require_screen_share\":1},\"questions\":[{\"id\":103,\"quiz_id\":20,\"question_text\":\"Which of the following legal principles was explicitly established by the 1648 Peace of Westphalia?\",\"option_a\":\"Sovereignty of nation\\u2011states over internal affairs\",\"option_b\":\"Doctrine of preemptive war\",\"option_c\":\"Concept of universal human rights\",\"option_d\":\"Right of secession for colonies\",\"correct_option\":\"A\",\"explanation\":\"The Peace of Westphalia recognized the territorial sovereignty of states, laying the foundation for modern international law.\",\"marks\":5,\"negative_marks\":0},{\"id\":104,\"quiz_id\":20,\"question_text\":\"In 2022, which country became the first to criminalize the creation and distribution of deep\\u2011fake political videos under its election law?\",\"option_a\":\"France\",\"option_b\":\"Germany\",\"option_c\":\"India\",\"option_d\":\"Australia\",\"correct_option\":\"A\",\"explanation\":\"France\\u2019s 2022 amendment to its electoral code made it a criminal offense to produce or share manipulated political content intended to deceive voters.\",\"marks\":5,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":1,\"randomize_questions\":1,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":1,\"require_screen_share\":1,\"tab_monitor_threshold\":3},\"question_order\":[103,104],\"option_orders\":{\"103\":[\"option_d\",\"option_b\",\"option_a\",\"option_c\"],\"104\":[\"option_d\",\"option_c\",\"option_a\",\"option_b\"]}}', '{\"103\":\"option_d\"}', 33, '2026-12-12 11:53:06', '2026-12-12 11:53:06', '[103,104]', '{\"103\":[\"option_d\",\"option_b\",\"option_a\",\"option_c\"],\"104\":[\"option_d\",\"option_c\",\"option_a\",\"option_b\"]}', '{\"one_question_per_page\":1,\"randomize_questions\":1,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":1,\"require_screen_share\":1,\"tab_monitor_threshold\":3}'),
(27, 5, 20, 'submitted', '2026-12-12 11:56:00', '2026-12-12 12:01:00', '{\"quiz\":{\"id\":20,\"college_id\":1,\"department_id\":1,\"session_id\":null,\"category_id\":5,\"title\":\"Genaral Konowldege\",\"description\":\"\",\"difficulty\":\"Easy\",\"class\":\"Sem 1\",\"timer_minutes\":5,\"pass_percentage\":40,\"total_marks\":10,\"status\":\"active\",\"allow_student_review\":0,\"created_by\":15,\"duplicated_from_id\":null,\"created_at\":\"2026-12-12 11:46:29\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":0,\"one_question_per_page\":1,\"randomize_questions\":1,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":3,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":1,\"require_screen_share\":1},\"questions\":[{\"id\":103,\"quiz_id\":20,\"question_text\":\"Which of the following legal principles was explicitly established by the 1648 Peace of Westphalia?\",\"option_a\":\"Sovereignty of nation\\u2011states over internal affairs\",\"option_b\":\"Doctrine of preemptive war\",\"option_c\":\"Concept of universal human rights\",\"option_d\":\"Right of secession for colonies\",\"correct_option\":\"A\",\"explanation\":\"The Peace of Westphalia recognized the territorial sovereignty of states, laying the foundation for modern international law.\",\"marks\":5,\"negative_marks\":0},{\"id\":104,\"quiz_id\":20,\"question_text\":\"In 2022, which country became the first to criminalize the creation and distribution of deep\\u2011fake political videos under its election law?\",\"option_a\":\"France\",\"option_b\":\"Germany\",\"option_c\":\"India\",\"option_d\":\"Australia\",\"correct_option\":\"A\",\"explanation\":\"France\\u2019s 2022 amendment to its electoral code made it a criminal offense to produce or share manipulated political content intended to deceive voters.\",\"marks\":5,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":1,\"randomize_questions\":1,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":1,\"require_screen_share\":1,\"tab_monitor_threshold\":3},\"question_order\":[104,103],\"option_orders\":{\"103\":[\"option_c\",\"option_d\",\"option_b\",\"option_a\"],\"104\":[\"option_b\",\"option_c\",\"option_a\",\"option_d\"]}}', '{\"104\":\"option_c\",\"103\":\"option_c\"}', 34, '2026-12-12 11:58:26', '2026-12-12 11:58:26', '[104,103]', '{\"103\":[\"option_c\",\"option_d\",\"option_b\",\"option_a\"],\"104\":[\"option_b\",\"option_c\",\"option_a\",\"option_d\"]}', '{\"one_question_per_page\":1,\"randomize_questions\":1,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":1,\"require_screen_share\":1,\"tab_monitor_threshold\":3}'),
(28, 5, 18, 'submitted', '2026-12-12 12:01:13', '2026-12-12 12:16:13', '{\"quiz\":{\"id\":18,\"college_id\":1,\"department_id\":1,\"session_id\":1,\"category_id\":5,\"title\":\"C Programming Basics\",\"description\":\"Pointers, loops, arrays, and memory management.\",\"difficulty\":\"Easy\",\"class\":\"Sem 1\",\"timer_minutes\":15,\"pass_percentage\":40,\"total_marks\":5,\"status\":\"active\",\"allow_student_review\":1,\"created_by\":32,\"duplicated_from_id\":null,\"created_at\":\"2026-12-11 18:22:19\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":1,\"subject_id\":1,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":1,\"one_question_per_page\":1,\"randomize_questions\":1,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":3,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0,\"require_screen_share\":1},\"questions\":[{\"id\":93,\"quiz_id\":18,\"question_text\":\"Which operator gives the memory address of a variable in C?\",\"option_a\":\"*\",\"option_b\":\"&\",\"option_c\":\"#\",\"option_d\":\"%\",\"correct_option\":\"B\",\"explanation\":\"The address-of operator & returns the memory address.\",\"marks\":1,\"negative_marks\":0},{\"id\":94,\"quiz_id\":18,\"question_text\":\"Which loop is guaranteed to execute at least once?\",\"option_a\":\"for\",\"option_b\":\"while\",\"option_c\":\"do-while\",\"option_d\":\"foreach\",\"correct_option\":\"C\",\"explanation\":\"do-while checks its condition after the loop body.\",\"marks\":1,\"negative_marks\":0},{\"id\":95,\"quiz_id\":18,\"question_text\":\"What is the size of char in C (in bytes)?\",\"option_a\":\"1\",\"option_b\":\"2\",\"option_c\":\"4\",\"option_d\":\"8\",\"correct_option\":\"A\",\"explanation\":\"A char is always 1 byte in C.\",\"marks\":1,\"negative_marks\":0},{\"id\":96,\"quiz_id\":18,\"question_text\":\"Which header file is required for printf()?\",\"option_a\":\"stdlib.h\",\"option_b\":\"stdio.h\",\"option_c\":\"string.h\",\"option_d\":\"math.h\",\"correct_option\":\"B\",\"explanation\":\"stdio.h declares standard input\\/output functions.\",\"marks\":1,\"negative_marks\":0},{\"id\":97,\"quiz_id\":18,\"question_text\":\"Array indexing in C starts at:\",\"option_a\":\"-1\",\"option_b\":\"0\",\"option_c\":\"1\",\"option_d\":\"2\",\"correct_option\":\"B\",\"explanation\":\"C arrays are zero-indexed.\",\"marks\":1,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":1,\"randomize_questions\":1,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0,\"require_screen_share\":1,\"tab_monitor_threshold\":3},\"question_order\":[96,95,97,94,93],\"option_orders\":{\"93\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"94\":[\"option_a\",\"option_c\",\"option_d\",\"option_b\"],\"95\":[\"option_a\",\"option_b\",\"option_d\",\"option_c\"],\"96\":[\"option_d\",\"option_b\",\"option_a\",\"option_c\"],\"97\":[\"option_a\",\"option_d\",\"option_c\",\"option_b\"]}}', '{\"96\":\"option_c\",\"95\":\"option_a\",\"97\":\"option_a\",\"94\":\"option_a\",\"93\":\"option_b\"}', 35, '2026-12-12 12:01:54', '2026-12-12 12:01:54', '[96,95,97,94,93]', '{\"93\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"94\":[\"option_a\",\"option_c\",\"option_d\",\"option_b\"],\"95\":[\"option_a\",\"option_b\",\"option_d\",\"option_c\"],\"96\":[\"option_d\",\"option_b\",\"option_a\",\"option_c\"],\"97\":[\"option_a\",\"option_d\",\"option_c\",\"option_b\"]}', '{\"one_question_per_page\":1,\"randomize_questions\":1,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":0,\"require_screen_share\":1,\"tab_monitor_threshold\":3}'),
(29, 5, 19, 'submitted', '2026-12-27 14:03:49', '2026-12-27 14:33:49', '{\"quiz\":{\"id\":19,\"college_id\":1,\"department_id\":1,\"session_id\":null,\"category_id\":1,\"title\":\"Software Testing\",\"description\":\"\",\"difficulty\":\"Hard\",\"class\":\"Sem 4\",\"timer_minutes\":30,\"pass_percentage\":40,\"total_marks\":15,\"status\":\"active\",\"allow_student_review\":0,\"created_by\":3,\"duplicated_from_id\":11,\"created_at\":\"2026-12-11 18:45:42\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":1,\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":1,\"require_screen_share\":1},\"questions\":[{\"id\":98,\"quiz_id\":19,\"question_text\":\"In statistical hypothesis testing for software reliability, which method is appropriate to compare failure rates of two versions given censored failure time data?\",\"option_a\":\"Paired t-test\",\"option_b\":\"Log-rank test\",\"option_c\":\"Chi-square test\",\"option_d\":\"ANOVA\",\"correct_option\":\"B\",\"explanation\":\"The log-rank test handles right\\u2011censored time\\u2011to\\u2011failure data and compares survival (failure) curves.\",\"marks\":3,\"negative_marks\":0},{\"id\":99,\"quiz_id\":19,\"question_text\":\"In test case prioritization using fault\\u2011exposing potential, which metric combines historical failure frequency and execution cost?\",\"option_a\":\"Fault\\u2011Detection Rate\",\"option_b\":\"Cost\\u2011Adjusted Fault Density\",\"option_c\":\"Expected Fault Detection (EFD)\",\"option_d\":\"Normalized Test Effectiveness\",\"correct_option\":\"C\",\"explanation\":\"EFD weights the likelihood of detecting a fault (historical frequency) by the test\'s execution cost.\",\"marks\":3,\"negative_marks\":0},{\"id\":100,\"quiz_id\":19,\"question_text\":\"Regarding mutation testing, which statement about the \\\"weak mutation\\\" criterion is FALSE?\",\"option_a\":\"It requires the mutant to be executed and cause a state change\",\"option_b\":\"It does not require the mutant\'s output to differ from the original program\",\"option_c\":\"It can be approximated using selective mutation operators\",\"option_d\":\"It is stronger than strong mutation\",\"correct_option\":\"D\",\"explanation\":\"Weak mutation is weaker than strong mutation; it only needs a state change, not an observable output difference.\",\"marks\":3,\"negative_marks\":0},{\"id\":101,\"quiz_id\":19,\"question_text\":\"In model\\u2011based testing, the coverage metric \\\"transition pair coverage\\\" ensures which of the following?\",\"option_a\":\"Every state is visited at least once\",\"option_b\":\"Every transition is executed at least once\",\"option_c\":\"Every ordered pair of adjacent transitions is exercised\",\"option_d\":\"Every possible path of length three is exercised\",\"correct_option\":\"C\",\"explanation\":\"Transition pair coverage requires each consecutive pair of transitions (i.e., two\\u2011step sequences) to be traversed.\",\"marks\":3,\"negative_marks\":0},{\"id\":102,\"quiz_id\":19,\"question_text\":\"When applying the ISO\\/IEC 29119 test process, which activity directly follows test planning?\",\"option_a\":\"Test design\",\"option_b\":\"Test implementation\",\"option_c\":\"Test execution\",\"option_d\":\"Test closure\",\"correct_option\":\"A\",\"explanation\":\"The standard specifies that after test planning, the next phase is test design.\",\"marks\":3,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":1,\"require_screen_share\":1,\"tab_monitor_threshold\":1},\"question_order\":[98,99,100,101,102],\"option_orders\":{\"98\":[\"option_a\",\"option_b\",\"option_d\",\"option_c\"],\"99\":[\"option_b\",\"option_c\",\"option_d\",\"option_a\"],\"100\":[\"option_d\",\"option_a\",\"option_c\",\"option_b\"],\"101\":[\"option_d\",\"option_b\",\"option_c\",\"option_a\"],\"102\":[\"option_c\",\"option_d\",\"option_a\",\"option_b\"]}}', '{\"98\":\"option_b\",\"99\":\"option_c\",\"100\":\"option_c\",\"101\":\"option_a\",\"102\":\"option_b\"}', 36, '2026-12-27 14:04:44', '2026-12-27 14:04:44', '[98,99,100,101,102]', '{\"98\":[\"option_a\",\"option_b\",\"option_d\",\"option_c\"],\"99\":[\"option_b\",\"option_c\",\"option_d\",\"option_a\"],\"100\":[\"option_d\",\"option_a\",\"option_c\",\"option_b\"],\"101\":[\"option_d\",\"option_b\",\"option_c\",\"option_a\"],\"102\":[\"option_c\",\"option_d\",\"option_a\",\"option_b\"]}', '{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":1,\"require_screen_share\":1,\"tab_monitor_threshold\":1}');
INSERT INTO `quiz_attempts` (`id`, `user_id`, `quiz_id`, `status`, `started_at`, `deadline`, `snapshot_json`, `answers_json`, `result_id`, `submitted_at`, `updated_at`, `question_order`, `option_orders`, `security_settings`) VALUES
(30, 5, 19, 'submitted', '2026-12-27 14:13:51', '2026-12-27 14:43:51', '{\"quiz\":{\"id\":19,\"college_id\":1,\"department_id\":1,\"session_id\":null,\"category_id\":1,\"title\":\"Software Testing\",\"description\":\"\",\"difficulty\":\"Hard\",\"class\":\"Sem 4\",\"timer_minutes\":30,\"pass_percentage\":40,\"total_marks\":15,\"status\":\"active\",\"allow_student_review\":0,\"created_by\":3,\"duplicated_from_id\":11,\"created_at\":\"2026-12-11 18:45:42\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":1,\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":1,\"require_screen_share\":1},\"questions\":[{\"id\":98,\"quiz_id\":19,\"question_text\":\"In statistical hypothesis testing for software reliability, which method is appropriate to compare failure rates of two versions given censored failure time data?\",\"option_a\":\"Paired t-test\",\"option_b\":\"Log-rank test\",\"option_c\":\"Chi-square test\",\"option_d\":\"ANOVA\",\"correct_option\":\"B\",\"explanation\":\"The log-rank test handles right\\u2011censored time\\u2011to\\u2011failure data and compares survival (failure) curves.\",\"marks\":3,\"negative_marks\":0},{\"id\":99,\"quiz_id\":19,\"question_text\":\"In test case prioritization using fault\\u2011exposing potential, which metric combines historical failure frequency and execution cost?\",\"option_a\":\"Fault\\u2011Detection Rate\",\"option_b\":\"Cost\\u2011Adjusted Fault Density\",\"option_c\":\"Expected Fault Detection (EFD)\",\"option_d\":\"Normalized Test Effectiveness\",\"correct_option\":\"C\",\"explanation\":\"EFD weights the likelihood of detecting a fault (historical frequency) by the test\'s execution cost.\",\"marks\":3,\"negative_marks\":0},{\"id\":100,\"quiz_id\":19,\"question_text\":\"Regarding mutation testing, which statement about the \\\"weak mutation\\\" criterion is FALSE?\",\"option_a\":\"It requires the mutant to be executed and cause a state change\",\"option_b\":\"It does not require the mutant\'s output to differ from the original program\",\"option_c\":\"It can be approximated using selective mutation operators\",\"option_d\":\"It is stronger than strong mutation\",\"correct_option\":\"D\",\"explanation\":\"Weak mutation is weaker than strong mutation; it only needs a state change, not an observable output difference.\",\"marks\":3,\"negative_marks\":0},{\"id\":101,\"quiz_id\":19,\"question_text\":\"In model\\u2011based testing, the coverage metric \\\"transition pair coverage\\\" ensures which of the following?\",\"option_a\":\"Every state is visited at least once\",\"option_b\":\"Every transition is executed at least once\",\"option_c\":\"Every ordered pair of adjacent transitions is exercised\",\"option_d\":\"Every possible path of length three is exercised\",\"correct_option\":\"C\",\"explanation\":\"Transition pair coverage requires each consecutive pair of transitions (i.e., two\\u2011step sequences) to be traversed.\",\"marks\":3,\"negative_marks\":0},{\"id\":102,\"quiz_id\":19,\"question_text\":\"When applying the ISO\\/IEC 29119 test process, which activity directly follows test planning?\",\"option_a\":\"Test design\",\"option_b\":\"Test implementation\",\"option_c\":\"Test execution\",\"option_d\":\"Test closure\",\"correct_option\":\"A\",\"explanation\":\"The standard specifies that after test planning, the next phase is test design.\",\"marks\":3,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":1,\"require_screen_share\":1,\"tab_monitor_threshold\":1},\"question_order\":[98,99,100,101,102],\"option_orders\":{\"98\":[\"option_b\",\"option_d\",\"option_a\",\"option_c\"],\"99\":[\"option_d\",\"option_a\",\"option_c\",\"option_b\"],\"100\":[\"option_c\",\"option_a\",\"option_b\",\"option_d\"],\"101\":[\"option_a\",\"option_d\",\"option_b\",\"option_c\"],\"102\":[\"option_c\",\"option_b\",\"option_a\",\"option_d\"]}}', '{\"98\":\"option_c\",\"99\":\"option_a\",\"100\":\"option_b\",\"101\":\"option_c\",\"102\":\"option_a\"}', 37, '2026-12-27 14:14:54', '2026-12-27 14:14:54', '[98,99,100,101,102]', '{\"98\":[\"option_b\",\"option_d\",\"option_a\",\"option_c\"],\"99\":[\"option_d\",\"option_a\",\"option_c\",\"option_b\"],\"100\":[\"option_c\",\"option_a\",\"option_b\",\"option_d\"],\"101\":[\"option_a\",\"option_d\",\"option_b\",\"option_c\"],\"102\":[\"option_c\",\"option_b\",\"option_a\",\"option_d\"]}', '{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":1,\"require_screen_share\":1,\"tab_monitor_threshold\":1}'),
(31, 34, 19, 'submitted', '2026-12-27 14:55:51', '2026-12-27 15:25:51', '{\"quiz\":{\"id\":19,\"college_id\":1,\"department_id\":1,\"session_id\":null,\"category_id\":1,\"title\":\"Software Testing\",\"description\":\"\",\"difficulty\":\"Hard\",\"class\":\"Sem 4\",\"timer_minutes\":30,\"pass_percentage\":40,\"total_marks\":15,\"status\":\"active\",\"allow_student_review\":0,\"created_by\":3,\"duplicated_from_id\":11,\"created_at\":\"2026-12-11 18:45:42\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":1,\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":1,\"require_screen_share\":1},\"questions\":[{\"id\":98,\"quiz_id\":19,\"question_text\":\"In statistical hypothesis testing for software reliability, which method is appropriate to compare failure rates of two versions given censored failure time data?\",\"option_a\":\"Paired t-test\",\"option_b\":\"Log-rank test\",\"option_c\":\"Chi-square test\",\"option_d\":\"ANOVA\",\"correct_option\":\"B\",\"explanation\":\"The log-rank test handles right\\u2011censored time\\u2011to\\u2011failure data and compares survival (failure) curves.\",\"marks\":3,\"negative_marks\":0},{\"id\":99,\"quiz_id\":19,\"question_text\":\"In test case prioritization using fault\\u2011exposing potential, which metric combines historical failure frequency and execution cost?\",\"option_a\":\"Fault\\u2011Detection Rate\",\"option_b\":\"Cost\\u2011Adjusted Fault Density\",\"option_c\":\"Expected Fault Detection (EFD)\",\"option_d\":\"Normalized Test Effectiveness\",\"correct_option\":\"C\",\"explanation\":\"EFD weights the likelihood of detecting a fault (historical frequency) by the test\'s execution cost.\",\"marks\":3,\"negative_marks\":0},{\"id\":100,\"quiz_id\":19,\"question_text\":\"Regarding mutation testing, which statement about the \\\"weak mutation\\\" criterion is FALSE?\",\"option_a\":\"It requires the mutant to be executed and cause a state change\",\"option_b\":\"It does not require the mutant\'s output to differ from the original program\",\"option_c\":\"It can be approximated using selective mutation operators\",\"option_d\":\"It is stronger than strong mutation\",\"correct_option\":\"D\",\"explanation\":\"Weak mutation is weaker than strong mutation; it only needs a state change, not an observable output difference.\",\"marks\":3,\"negative_marks\":0},{\"id\":101,\"quiz_id\":19,\"question_text\":\"In model\\u2011based testing, the coverage metric \\\"transition pair coverage\\\" ensures which of the following?\",\"option_a\":\"Every state is visited at least once\",\"option_b\":\"Every transition is executed at least once\",\"option_c\":\"Every ordered pair of adjacent transitions is exercised\",\"option_d\":\"Every possible path of length three is exercised\",\"correct_option\":\"C\",\"explanation\":\"Transition pair coverage requires each consecutive pair of transitions (i.e., two\\u2011step sequences) to be traversed.\",\"marks\":3,\"negative_marks\":0},{\"id\":102,\"quiz_id\":19,\"question_text\":\"When applying the ISO\\/IEC 29119 test process, which activity directly follows test planning?\",\"option_a\":\"Test design\",\"option_b\":\"Test implementation\",\"option_c\":\"Test execution\",\"option_d\":\"Test closure\",\"correct_option\":\"A\",\"explanation\":\"The standard specifies that after test planning, the next phase is test design.\",\"marks\":3,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":1,\"require_screen_share\":1,\"tab_monitor_threshold\":1},\"question_order\":[98,99,100,101,102],\"option_orders\":{\"98\":[\"option_b\",\"option_a\",\"option_c\",\"option_d\"],\"99\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"100\":[\"option_a\",\"option_c\",\"option_b\",\"option_d\"],\"101\":[\"option_d\",\"option_c\",\"option_a\",\"option_b\"],\"102\":[\"option_d\",\"option_a\",\"option_b\",\"option_c\"]}}', '{\"98\":\"option_b\"}', 38, '2026-12-27 14:56:13', '2026-12-27 14:56:13', '[98,99,100,101,102]', '{\"98\":[\"option_b\",\"option_a\",\"option_c\",\"option_d\"],\"99\":[\"option_a\",\"option_b\",\"option_c\",\"option_d\"],\"100\":[\"option_a\",\"option_c\",\"option_b\",\"option_d\"],\"101\":[\"option_d\",\"option_c\",\"option_a\",\"option_b\"],\"102\":[\"option_d\",\"option_a\",\"option_b\",\"option_c\"]}', '{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":1,\"require_screen_share\":1,\"tab_monitor_threshold\":1}'),
(32, 34, 19, 'submitted', '2026-12-27 14:56:39', '2026-12-27 15:26:39', '{\"quiz\":{\"id\":19,\"college_id\":1,\"department_id\":1,\"session_id\":null,\"category_id\":1,\"title\":\"Software Testing\",\"description\":\"\",\"difficulty\":\"Hard\",\"class\":\"Sem 4\",\"timer_minutes\":30,\"pass_percentage\":40,\"total_marks\":15,\"status\":\"active\",\"allow_student_review\":0,\"created_by\":3,\"duplicated_from_id\":11,\"created_at\":\"2026-12-11 18:45:42\",\"start_date\":null,\"end_date\":null,\"mode\":\"exam\",\"negative_marking\":0,\"negative_value\":\"0.25\",\"schedule_start\":null,\"schedule_end\":null,\"semester_id\":null,\"subject_id\":null,\"max_tab_warnings\":3,\"tab_warning_action\":\"warn\",\"is_scheduled\":0,\"target_semester\":null,\"timezone\":\"Asia\\/Kolkata\",\"email_notified\":0,\"attempt_limit\":0,\"learning_enabled\":1,\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"tab_monitor_threshold\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":1,\"require_screen_share\":1},\"questions\":[{\"id\":98,\"quiz_id\":19,\"question_text\":\"In statistical hypothesis testing for software reliability, which method is appropriate to compare failure rates of two versions given censored failure time data?\",\"option_a\":\"Paired t-test\",\"option_b\":\"Log-rank test\",\"option_c\":\"Chi-square test\",\"option_d\":\"ANOVA\",\"correct_option\":\"B\",\"explanation\":\"The log-rank test handles right\\u2011censored time\\u2011to\\u2011failure data and compares survival (failure) curves.\",\"marks\":3,\"negative_marks\":0},{\"id\":99,\"quiz_id\":19,\"question_text\":\"In test case prioritization using fault\\u2011exposing potential, which metric combines historical failure frequency and execution cost?\",\"option_a\":\"Fault\\u2011Detection Rate\",\"option_b\":\"Cost\\u2011Adjusted Fault Density\",\"option_c\":\"Expected Fault Detection (EFD)\",\"option_d\":\"Normalized Test Effectiveness\",\"correct_option\":\"C\",\"explanation\":\"EFD weights the likelihood of detecting a fault (historical frequency) by the test\'s execution cost.\",\"marks\":3,\"negative_marks\":0},{\"id\":100,\"quiz_id\":19,\"question_text\":\"Regarding mutation testing, which statement about the \\\"weak mutation\\\" criterion is FALSE?\",\"option_a\":\"It requires the mutant to be executed and cause a state change\",\"option_b\":\"It does not require the mutant\'s output to differ from the original program\",\"option_c\":\"It can be approximated using selective mutation operators\",\"option_d\":\"It is stronger than strong mutation\",\"correct_option\":\"D\",\"explanation\":\"Weak mutation is weaker than strong mutation; it only needs a state change, not an observable output difference.\",\"marks\":3,\"negative_marks\":0},{\"id\":101,\"quiz_id\":19,\"question_text\":\"In model\\u2011based testing, the coverage metric \\\"transition pair coverage\\\" ensures which of the following?\",\"option_a\":\"Every state is visited at least once\",\"option_b\":\"Every transition is executed at least once\",\"option_c\":\"Every ordered pair of adjacent transitions is exercised\",\"option_d\":\"Every possible path of length three is exercised\",\"correct_option\":\"C\",\"explanation\":\"Transition pair coverage requires each consecutive pair of transitions (i.e., two\\u2011step sequences) to be traversed.\",\"marks\":3,\"negative_marks\":0},{\"id\":102,\"quiz_id\":19,\"question_text\":\"When applying the ISO\\/IEC 29119 test process, which activity directly follows test planning?\",\"option_a\":\"Test design\",\"option_b\":\"Test implementation\",\"option_c\":\"Test execution\",\"option_d\":\"Test closure\",\"correct_option\":\"A\",\"explanation\":\"The standard specifies that after test planning, the next phase is test design.\",\"marks\":3,\"negative_marks\":0}],\"security\":{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":1,\"require_screen_share\":1,\"tab_monitor_threshold\":1},\"question_order\":[98,99,100,101,102],\"option_orders\":{\"98\":[\"option_a\",\"option_c\",\"option_b\",\"option_d\"],\"99\":[\"option_d\",\"option_a\",\"option_b\",\"option_c\"],\"100\":[\"option_c\",\"option_a\",\"option_b\",\"option_d\"],\"101\":[\"option_c\",\"option_b\",\"option_a\",\"option_d\"],\"102\":[\"option_d\",\"option_b\",\"option_a\",\"option_c\"]}}', '{\"98\":\"option_a\",\"99\":\"option_d\",\"100\":\"option_a\",\"101\":\"option_b\",\"102\":\"option_c\"}', 39, '2026-12-27 14:57:18', '2026-12-27 14:57:18', '[98,99,100,101,102]', '{\"98\":[\"option_a\",\"option_c\",\"option_b\",\"option_d\"],\"99\":[\"option_d\",\"option_a\",\"option_b\",\"option_c\"],\"100\":[\"option_c\",\"option_a\",\"option_b\",\"option_d\"],\"101\":[\"option_c\",\"option_b\",\"option_a\",\"option_d\"],\"102\":[\"option_d\",\"option_b\",\"option_a\",\"option_c\"]}', '{\"one_question_per_page\":1,\"randomize_questions\":0,\"shuffle_options\":1,\"tab_monitor_enabled\":1,\"enable_watermark\":1,\"enable_policy_notice\":1,\"enable_webcam\":1,\"require_screen_share\":1,\"tab_monitor_threshold\":1}'),
(33, 63, 21, 'submitted', '2024-10-14 10:04:00', '2024-10-14 10:34:00', '{\"quiz_id\":21,\"title\":\"C Programming Basics (2024-25 Archive)\",\"seeded\":true}', '{\"105\":\"B\",\"106\":\"A\",\"107\":\"C\",\"108\":\"B\",\"109\":\"C\"}', 40, '2024-10-14 10:15:00', '2024-10-14 10:15:00', NULL, NULL, NULL),
(34, 64, 23, 'submitted', '2024-11-22 10:07:00', '2024-11-22 10:37:00', '{\"quiz_id\":23,\"title\":\"Engineering Mechanics Final (2024-25)\",\"seeded\":true}', '{\"115\":\"C\",\"116\":\"C\",\"117\":\"B\",\"118\":\"B\",\"119\":\"B\"}', 41, '2024-11-22 10:25:00', '2024-11-22 10:25:00', NULL, NULL, NULL),
(35, 65, 21, 'submitted', '2024-10-15 10:52:00', '2024-10-15 11:22:00', '{\"quiz_id\":21,\"title\":\"C Programming Basics (2024-25 Archive)\",\"seeded\":true}', '{\"105\":\"B\",\"106\":\"A\",\"107\":\"C\",\"108\":\"B\",\"109\":\"D\"}', 42, '2024-10-15 11:05:00', '2024-10-15 11:05:00', NULL, NULL, NULL),
(36, 59, 21, 'submitted', '2024-10-16 09:31:00', '2024-10-16 10:01:00', '{\"quiz_id\":21,\"title\":\"C Programming Basics (2024-25 Archive)\",\"seeded\":true}', '{\"105\":\"B\",\"106\":\"A\",\"107\":\"C\",\"108\":\"B\",\"109\":\"C\"}', 43, '2024-10-16 09:40:00', '2024-10-16 09:40:00', NULL, NULL, NULL),
(37, 60, 21, 'submitted', '2024-10-16 14:06:00', '2024-10-16 14:36:00', '{\"quiz_id\":21,\"title\":\"C Programming Basics (2024-25 Archive)\",\"seeded\":true}', '{\"105\":\"B\",\"106\":\"A\",\"107\":\"C\",\"108\":\"B\",\"109\":\"D\"}', 44, '2024-10-16 14:20:00', '2024-10-16 14:20:00', NULL, NULL, NULL),
(38, 63, 22, 'submitted', '2025-02-20 10:54:00', '2025-02-20 11:24:00', '{\"quiz_id\":22,\"title\":\"SQL & Normalization Fundamentals (2024-25)\",\"seeded\":true}', '{\"110\":\"B\",\"111\":\"B\",\"112\":\"B\",\"113\":\"C\",\"114\":\"A\"}', 45, '2025-02-20 11:10:00', '2025-02-20 11:10:00', NULL, NULL, NULL),
(39, 65, 22, 'submitted', '2025-02-21 15:11:00', '2025-02-21 15:41:00', '{\"quiz_id\":22,\"title\":\"SQL & Normalization Fundamentals (2024-25)\",\"seeded\":true}', '{\"110\":\"B\",\"111\":\"B\",\"112\":\"B\",\"113\":\"C\",\"114\":\"B\"}', 46, '2025-02-21 15:30:00', '2025-02-21 15:30:00', NULL, NULL, NULL),
(40, 66, 22, 'submitted', '2025-02-22 09:44:00', '2025-02-22 10:14:00', '{\"quiz_id\":22,\"title\":\"SQL & Normalization Fundamentals (2024-25)\",\"seeded\":true}', '{\"110\":\"B\",\"111\":\"B\",\"112\":\"B\",\"113\":\"C\",\"114\":\"B\"}', 47, '2025-02-22 10:05:00', '2025-02-22 10:05:00', NULL, NULL, NULL),
(41, 59, 22, 'submitted', '2025-03-04 12:00:00', '2025-03-04 12:30:00', '{\"quiz_id\":22,\"title\":\"SQL & Normalization Fundamentals (2024-25)\",\"seeded\":true}', '{\"110\":\"B\",\"111\":\"B\",\"112\":\"B\",\"113\":\"C\",\"114\":\"A\"}', 48, '2025-03-04 12:15:00', '2025-03-04 12:15:00', NULL, NULL, NULL),
(42, 36, 22, 'submitted', '2025-03-05 16:18:00', '2025-03-05 16:48:00', '{\"quiz_id\":22,\"title\":\"SQL & Normalization Fundamentals (2024-25)\",\"seeded\":true}', '{\"110\":\"B\",\"111\":\"B\",\"112\":\"B\",\"113\":\"D\",\"114\":\"B\"}', 49, '2025-03-05 16:40:00', '2025-03-05 16:40:00', NULL, NULL, NULL),
(43, 37, 21, 'submitted', '2025-04-11 10:18:00', '2025-04-11 10:48:00', '{\"quiz_id\":21,\"title\":\"C Programming Basics (2024-25 Archive)\",\"seeded\":true}', '{\"105\":\"B\",\"106\":\"A\",\"107\":\"C\",\"108\":\"B\",\"109\":\"D\"}', 50, '2025-04-11 10:30:00', '2025-04-11 10:30:00', NULL, NULL, NULL),
(44, 38, 22, 'submitted', '2025-05-09 10:43:00', '2025-05-09 11:13:00', '{\"quiz_id\":22,\"title\":\"SQL & Normalization Fundamentals (2024-25)\",\"seeded\":true}', '{\"110\":\"B\",\"111\":\"B\",\"112\":\"B\",\"113\":\"C\",\"114\":\"B\"}', 51, '2025-05-09 11:00:00', '2025-05-09 11:00:00', NULL, NULL, NULL),
(45, 64, 27, 'submitted', '2025-06-03 10:01:00', '2025-06-03 10:31:00', '{\"quiz_id\":27,\"title\":\"Surveying & Leveling Exam (2025-26)\",\"seeded\":true}', '{\"135\":\"B\",\"136\":\"B\",\"137\":\"B\",\"138\":\"C\",\"139\":\"C\"}', 52, '2025-06-03 10:20:00', '2025-06-03 10:20:00', NULL, NULL, NULL),
(46, 5, 21, 'submitted', '2025-08-18 10:50:00', '2025-08-18 11:20:00', '{\"quiz_id\":21,\"title\":\"C Programming Basics (2024-25 Archive)\",\"seeded\":true}', '{\"105\":\"B\",\"106\":\"A\",\"107\":\"C\",\"108\":\"B\",\"109\":\"D\"}', 53, '2025-08-18 11:00:00', '2025-08-18 11:00:00', NULL, NULL, NULL),
(47, 7, 21, 'submitted', '2025-08-19 09:56:00', '2025-08-19 10:26:00', '{\"quiz_id\":21,\"title\":\"C Programming Basics (2024-25 Archive)\",\"seeded\":true}', '{\"105\":\"B\",\"106\":\"A\",\"107\":\"C\",\"108\":\"B\",\"109\":\"D\"}', 54, '2025-08-19 10:10:00', '2025-08-19 10:10:00', NULL, NULL, NULL),
(48, 59, 24, 'submitted', '2025-09-27 10:14:00', '2025-09-27 10:44:00', '{\"quiz_id\":24,\"title\":\"Java OOP & Collections (2025-26)\",\"seeded\":true}', '{\"120\":\"B\",\"121\":\"C\",\"122\":\"C\",\"123\":\"B\",\"124\":\"C\"}', 55, '2025-09-27 10:30:00', '2025-09-27 10:30:00', NULL, NULL, NULL),
(49, 60, 24, 'submitted', '2025-09-28 13:42:00', '2025-09-28 14:12:00', '{\"quiz_id\":24,\"title\":\"Java OOP & Collections (2025-26)\",\"seeded\":true}', '{\"120\":\"B\",\"121\":\"C\",\"122\":\"C\",\"123\":\"B\",\"124\":\"D\"}', 56, '2025-09-28 14:00:00', '2025-09-28 14:00:00', NULL, NULL, NULL),
(50, 51, 24, 'submitted', '2025-10-05 11:00:00', '2025-10-05 11:30:00', '{\"quiz_id\":24,\"title\":\"Java OOP & Collections (2025-26)\",\"seeded\":true}', '{\"120\":\"B\",\"121\":\"C\",\"122\":\"C\",\"123\":\"B\",\"124\":\"D\"}', 57, '2025-10-05 11:20:00', '2025-10-05 11:20:00', NULL, NULL, NULL),
(51, 56, 27, 'submitted', '2025-10-24 10:27:00', '2025-10-24 10:57:00', '{\"quiz_id\":27,\"title\":\"Surveying & Leveling Exam (2025-26)\",\"seeded\":true}', '{\"135\":\"B\",\"136\":\"B\",\"137\":\"B\",\"138\":\"C\",\"139\":\"C\"}', 58, '2025-10-24 10:45:00', '2025-10-24 10:45:00', NULL, NULL, NULL),
(52, 67, 24, 'submitted', '2025-10-28 16:06:00', '2025-10-28 16:36:00', '{\"quiz_id\":24,\"title\":\"Java OOP & Collections (2025-26)\",\"seeded\":true}', '{\"120\":\"B\",\"121\":\"D\",\"122\":\"D\",\"123\":\"C\",\"124\":\"D\"}', 59, '2025-10-28 16:30:00', '2025-10-28 16:30:00', NULL, NULL, NULL),
(53, 65, 25, 'submitted', '2025-11-16 13:59:00', '2025-11-16 14:29:00', '{\"quiz_id\":25,\"title\":\"Data Structures & Algorithms (2025-26)\",\"seeded\":true}', '{\"125\":\"B\",\"126\":\"B\",\"127\":\"C\",\"128\":\"C\",\"129\":\"B\"}', 60, '2025-11-16 14:20:00', '2025-11-16 14:20:00', NULL, NULL, NULL),
(54, 59, 25, 'submitted', '2025-11-17 14:48:00', '2025-11-17 15:18:00', '{\"quiz_id\":25,\"title\":\"Data Structures & Algorithms (2025-26)\",\"seeded\":true}', '{\"125\":\"B\",\"126\":\"B\",\"127\":\"C\",\"128\":\"C\",\"129\":\"C\"}', 61, '2025-11-17 15:10:00', '2025-11-17 15:10:00', NULL, NULL, NULL),
(55, 34, 25, 'submitted', '2025-11-18 09:37:00', '2025-11-18 10:07:00', '{\"quiz_id\":25,\"title\":\"Data Structures & Algorithms (2025-26)\",\"seeded\":true}', '{\"125\":\"B\",\"126\":\"B\",\"127\":\"C\",\"128\":\"C\",\"129\":\"C\"}', 62, '2025-11-18 10:00:00', '2025-11-18 10:00:00', NULL, NULL, NULL),
(56, 35, 25, 'submitted', '2025-11-19 11:05:00', '2025-11-19 11:35:00', '{\"quiz_id\":25,\"title\":\"Data Structures & Algorithms (2025-26)\",\"seeded\":true}', '{\"125\":\"B\",\"126\":\"B\",\"127\":\"C\",\"128\":\"D\",\"129\":\"C\"}', 63, '2025-11-19 11:30:00', '2025-11-19 11:30:00', NULL, NULL, NULL),
(57, 54, 28, 'submitted', '2026-02-07 11:01:00', '2026-02-07 11:31:00', '{\"quiz_id\":28,\"title\":\"Web Technologies & REST APIs (2025-26)\",\"seeded\":true}', '{\"140\":\"B\",\"141\":\"B\",\"142\":\"C\",\"143\":\"B\",\"144\":\"C\"}', 64, '2026-02-07 11:15:00', '2026-02-07 11:15:00', NULL, NULL, NULL),
(58, 61, 28, 'submitted', '2026-02-08 14:15:00', '2026-02-08 14:45:00', '{\"quiz_id\":28,\"title\":\"Web Technologies & REST APIs (2025-26)\",\"seeded\":true}', '{\"140\":\"B\",\"141\":\"B\",\"142\":\"C\",\"143\":\"B\",\"144\":\"D\"}', 65, '2026-02-08 14:30:00', '2026-02-08 14:30:00', NULL, NULL, NULL),
(59, 57, 28, 'submitted', '2026-02-09 09:28:00', '2026-02-09 09:58:00', '{\"quiz_id\":28,\"title\":\"Web Technologies & REST APIs (2025-26)\",\"seeded\":true}', '{\"140\":\"B\",\"141\":\"B\",\"142\":\"C\",\"143\":\"B\",\"144\":\"C\"}', 66, '2026-02-09 09:40:00', '2026-02-09 09:40:00', NULL, NULL, NULL),
(60, 66, 28, 'submitted', '2026-02-10 10:37:00', '2026-02-10 11:07:00', '{\"quiz_id\":28,\"title\":\"Web Technologies & REST APIs (2025-26)\",\"seeded\":true}', '{\"140\":\"B\",\"141\":\"B\",\"142\":\"C\",\"143\":\"B\",\"144\":\"C\"}', 67, '2026-02-10 10:50:00', '2026-02-10 10:50:00', NULL, NULL, NULL),
(61, 65, 26, 'submitted', '2026-03-12 09:51:00', '2026-03-12 10:21:00', '{\"quiz_id\":26,\"title\":\"Operating Systems Mid-Sem (2025-26)\",\"seeded\":true}', '{\"130\":\"C\",\"131\":\"C\",\"132\":\"B\",\"133\":\"B\",\"134\":\"C\"}', 68, '2026-03-12 10:15:00', '2026-03-12 10:15:00', NULL, NULL, NULL),
(62, 59, 26, 'submitted', '2026-03-12 10:15:00', '2026-03-12 10:45:00', '{\"quiz_id\":26,\"title\":\"Operating Systems Mid-Sem (2025-26)\",\"seeded\":true}', '{\"130\":\"C\",\"131\":\"C\",\"132\":\"B\",\"133\":\"B\",\"134\":\"B\"}', 69, '2026-03-12 10:35:00', '2026-03-12 10:35:00', NULL, NULL, NULL),
(63, 60, 26, 'submitted', '2026-03-13 10:38:00', '2026-03-13 11:08:00', '{\"quiz_id\":26,\"title\":\"Operating Systems Mid-Sem (2025-26)\",\"seeded\":true}', '{\"130\":\"C\",\"131\":\"C\",\"132\":\"B\",\"133\":\"C\",\"134\":\"C\"}', 70, '2026-03-13 11:05:00', '2026-03-13 11:05:00', NULL, NULL, NULL),
(64, 55, 29, 'submitted', '2026-03-21 10:02:00', '2026-03-21 10:32:00', '{\"quiz_id\":29,\"title\":\"Thermodynamics & Cycles (2025-26)\",\"seeded\":true}', '{\"145\":\"C\",\"146\":\"B\",\"147\":\"C\",\"148\":\"A\",\"149\":\"C\"}', 71, '2026-03-21 10:20:00', '2026-03-21 10:20:00', NULL, NULL, NULL),
(65, 58, 29, 'submitted', '2026-03-21 10:41:00', '2026-03-21 11:11:00', '{\"quiz_id\":29,\"title\":\"Thermodynamics & Cycles (2025-26)\",\"seeded\":true}', '{\"145\":\"C\",\"146\":\"B\",\"147\":\"C\",\"148\":\"A\",\"149\":\"C\"}', 72, '2026-03-21 11:00:00', '2026-03-21 11:00:00', NULL, NULL, NULL),
(66, 62, 29, 'submitted', '2026-03-22 13:59:00', '2026-03-22 14:29:00', '{\"quiz_id\":29,\"title\":\"Thermodynamics & Cycles (2025-26)\",\"seeded\":true}', '{\"145\":\"C\",\"146\":\"B\",\"147\":\"C\",\"148\":\"A\",\"149\":\"B\"}', 73, '2026-03-22 14:15:00', '2026-03-22 14:15:00', NULL, NULL, NULL),
(67, 68, 24, 'submitted', '2026-04-14 10:30:00', '2026-04-14 11:00:00', '{\"quiz_id\":24,\"title\":\"Java OOP & Collections (2025-26)\",\"seeded\":true}', '{\"120\":\"B\",\"121\":\"D\",\"122\":\"D\",\"123\":\"C\",\"124\":\"D\"}', 74, '2026-04-14 10:45:00', '2026-04-14 10:45:00', NULL, NULL, NULL),
(68, 67, 25, 'submitted', '2026-05-08 15:22:00', '2026-05-08 15:52:00', '{\"quiz_id\":25,\"title\":\"Data Structures & Algorithms (2025-26)\",\"seeded\":true}', '{\"125\":\"B\",\"126\":\"C\",\"127\":\"D\",\"128\":\"D\",\"129\":\"C\"}', 75, '2026-05-08 15:50:00', '2026-05-08 15:50:00', NULL, NULL, NULL),
(69, 66, 26, 'submitted', '2026-06-02 09:54:00', '2026-06-02 10:24:00', '{\"quiz_id\":26,\"title\":\"Operating Systems Mid-Sem (2025-26)\",\"seeded\":true}', '{\"130\":\"C\",\"131\":\"C\",\"132\":\"B\",\"133\":\"B\",\"134\":\"C\"}', 76, '2026-06-02 10:15:00', '2026-06-02 10:15:00', NULL, NULL, NULL),
(70, 47, 21, 'submitted', '2026-08-24 10:09:00', '2026-08-24 10:39:00', '{\"quiz_id\":21,\"title\":\"C Programming Basics (2024-25 Archive)\",\"seeded\":true}', '{\"105\":\"B\",\"106\":\"A\",\"107\":\"C\",\"108\":\"B\",\"109\":\"D\"}', 77, '2026-08-24 10:20:00', '2026-08-24 10:20:00', NULL, NULL, NULL),
(71, 48, 23, 'submitted', '2026-08-26 11:09:00', '2026-08-26 11:39:00', '{\"quiz_id\":23,\"title\":\"Engineering Mechanics Final (2024-25)\",\"seeded\":true}', '{\"115\":\"C\",\"116\":\"C\",\"117\":\"B\",\"118\":\"C\",\"119\":\"B\"}', 78, '2026-08-26 11:30:00', '2026-08-26 11:30:00', NULL, NULL, NULL),
(72, 49, 32, 'submitted', '2026-09-18 14:00:00', '2026-09-18 14:30:00', '{\"quiz_id\":32,\"title\":\"Cloud & DevOps Practice Pack (2026-27)\",\"seeded\":true}', '{\"160\":\"B\",\"161\":\"B\",\"162\":\"C\",\"163\":\"B\",\"164\":\"C\"}', 79, '2026-09-18 14:10:00', '2026-09-18 14:10:00', NULL, NULL, NULL),
(73, 50, 33, 'submitted', '2026-09-22 10:24:00', '2026-09-22 10:54:00', '{\"quiz_id\":33,\"title\":\"Manufacturing Processes Quiz (2026-27)\",\"seeded\":true}', '{\"165\":\"B\",\"166\":\"B\",\"167\":\"A\",\"168\":\"C\",\"169\":\"C\"}', 80, '2026-09-22 10:40:00', '2026-09-22 10:40:00', NULL, NULL, NULL),
(74, 59, 30, 'submitted', '2026-11-08 10:06:00', '2026-11-08 10:36:00', '{\"quiz_id\":30,\"title\":\"PHP 8 & MySQLi Proctored Exam (2026-27)\",\"seeded\":true}', '{\"150\":\"C\",\"151\":\"C\",\"152\":\"A\",\"153\":\"B\",\"154\":\"C\"}', 81, '2026-11-08 10:25:00', '2026-11-08 10:25:00', NULL, NULL, NULL),
(75, 60, 30, 'submitted', '2026-11-09 10:36:00', '2026-11-09 11:06:00', '{\"quiz_id\":30,\"title\":\"PHP 8 & MySQLi Proctored Exam (2026-27)\",\"seeded\":true}', '{\"150\":\"C\",\"151\":\"C\",\"152\":\"A\",\"153\":\"B\",\"154\":\"D\"}', 82, '2026-11-09 11:00:00', '2026-11-09 11:00:00', NULL, NULL, NULL),
(76, 5, 30, 'submitted', '2026-11-10 14:54:00', '2026-11-10 15:24:00', '{\"quiz_id\":30,\"title\":\"PHP 8 & MySQLi Proctored Exam (2026-27)\",\"seeded\":true}', '{\"150\":\"C\",\"151\":\"C\",\"152\":\"A\",\"153\":\"B\",\"154\":\"D\"}', 83, '2026-11-10 15:15:00', '2026-11-10 15:15:00', NULL, NULL, NULL),
(77, 7, 30, 'submitted', '2026-11-11 10:23:00', '2026-11-11 10:53:00', '{\"quiz_id\":30,\"title\":\"PHP 8 & MySQLi Proctored Exam (2026-27)\",\"seeded\":true}', '{\"150\":\"C\",\"151\":\"C\",\"152\":\"A\",\"153\":\"C\",\"154\":\"D\"}', 84, '2026-11-11 10:50:00', '2026-11-11 10:50:00', NULL, NULL, NULL),
(78, 59, 31, 'submitted', '2026-12-03 09:23:00', '2026-12-03 09:53:00', '{\"quiz_id\":31,\"title\":\"Computer Networks Mastery (2026-27)\",\"seeded\":true}', '{\"155\":\"B\",\"156\":\"C\",\"157\":\"C\",\"158\":\"B\",\"159\":\"C\"}', 85, '2026-12-03 09:40:00', '2026-12-03 09:40:00', NULL, NULL, NULL),
(79, 60, 31, 'submitted', '2026-12-04 14:01:00', '2026-12-04 14:31:00', '{\"quiz_id\":31,\"title\":\"Computer Networks Mastery (2026-27)\",\"seeded\":true}', '{\"155\":\"B\",\"156\":\"C\",\"157\":\"C\",\"158\":\"B\",\"159\":\"D\"}', 86, '2026-12-04 14:20:00', '2026-12-04 14:20:00', NULL, NULL, NULL),
(80, 61, 32, 'submitted', '2026-12-12 10:06:00', '2026-12-12 10:36:00', '{\"quiz_id\":32,\"title\":\"Cloud & DevOps Practice Pack (2026-27)\",\"seeded\":true}', '{\"160\":\"B\",\"161\":\"B\",\"162\":\"C\",\"163\":\"B\",\"164\":\"B\"}', 87, '2026-12-12 10:15:00', '2026-12-12 10:15:00', NULL, NULL, NULL),
(81, 53, 32, 'submitted', '2026-12-15 15:54:00', '2026-12-15 16:24:00', '{\"quiz_id\":32,\"title\":\"Cloud & DevOps Practice Pack (2026-27)\",\"seeded\":true}', '{\"160\":\"B\",\"161\":\"B\",\"162\":\"C\",\"163\":\"B\",\"164\":\"C\"}', 88, '2026-12-15 16:05:00', '2026-12-15 16:05:00', NULL, NULL, NULL),
(82, 62, 33, 'submitted', '2026-12-16 11:11:00', '2026-12-16 11:41:00', '{\"quiz_id\":33,\"title\":\"Manufacturing Processes Quiz (2026-27)\",\"seeded\":true}', '{\"165\":\"B\",\"166\":\"B\",\"167\":\"A\",\"168\":\"B\",\"169\":\"C\"}', 89, '2026-12-16 11:25:00', '2026-12-16 11:25:00', NULL, NULL, NULL),
(83, 57, 31, 'submitted', '2026-12-20 11:52:00', '2026-12-20 12:22:00', '{\"quiz_id\":31,\"title\":\"Computer Networks Mastery (2026-27)\",\"seeded\":true}', '{\"155\":\"B\",\"156\":\"C\",\"157\":\"C\",\"158\":\"B\",\"159\":\"D\"}', 90, '2026-12-20 12:10:00', '2026-12-20 12:10:00', NULL, NULL, NULL),
(84, 58, 33, 'submitted', '2026-12-22 15:25:00', '2026-12-22 15:55:00', '{\"quiz_id\":33,\"title\":\"Manufacturing Processes Quiz (2026-27)\",\"seeded\":true}', '{\"165\":\"B\",\"166\":\"B\",\"167\":\"A\",\"168\":\"B\",\"169\":\"C\"}', 91, '2026-12-22 15:40:00', '2026-12-22 15:40:00', NULL, NULL, NULL),
(85, 47, 31, 'in_progress', '2026-12-27 14:40:00', '2026-12-27 15:10:00', '{\"seeded_in_progress\":true}', '{}', NULL, NULL, '2026-12-27 14:40:00', NULL, NULL, NULL),
(86, 54, 32, 'in_progress', '2026-12-27 15:05:00', '2026-12-27 15:35:00', '{\"seeded_in_progress\":true}', '{}', NULL, NULL, '2026-12-27 15:05:00', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `quiz_attempt_screenshots`
--

CREATE TABLE `quiz_attempt_screenshots` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `result_id` int(11) DEFAULT NULL,
  `quiz_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `capture_stage` enum('start','attempt','submit') NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `mime_type` varchar(40) NOT NULL DEFAULT 'image/png',
  `file_size` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `sha256` char(64) NOT NULL,
  `consented_at` datetime NOT NULL DEFAULT current_timestamp(),
  `captured_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quiz_attempt_screenshots`
--

INSERT INTO `quiz_attempt_screenshots` (`id`, `attempt_id`, `result_id`, `quiz_id`, `user_id`, `capture_stage`, `file_path`, `mime_type`, `file_size`, `sha256`, `consented_at`, `captured_at`) VALUES
(1, 21, 28, 11, 5, 'start', 'quiz-screenshots/e36a72cb297424a8c1ddf7783e6add00fd7e40b4.png', 'image/png', 370667, 'b79eb61dbef687e6d5b46e57c946db4ebcb7ab5f8b36cb9a83d2f42b52fa522a', '2026-12-12 11:36:30', '2026-12-12 11:36:30'),
(2, 21, 28, 11, 5, 'attempt', 'quiz-screenshots/75698234e822bfed65aa978329146f6bb6b90b8f.png', 'image/png', 384039, '8085b459ff7a72131b492a5eb432a35c7209062f723e0458c8345c7bb0ba561b', '2026-12-12 11:36:35', '2026-12-12 11:36:35'),
(3, 21, 28, 11, 5, 'submit', 'quiz-screenshots/71d1893d65085785d0ef041200a15b09c11b41c2.png', 'image/png', 383648, 'e90bcc12e9a3a05f7aa549204d03e8e6c088d9a32652fb0b708a1867dd4d1f50', '2026-12-12 11:36:38', '2026-12-12 11:36:38'),
(4, 25, 32, 11, 5, 'start', 'quiz-screenshots/af507a61cacbb67bd99306c0a2fcea0a66bef0ad.png', 'image/png', 260517, 'c594eb5010a0a78e069aef181a23b71e75a99ee7b8b1716abef27dfcdf50e0a8', '2026-12-12 11:43:20', '2026-12-12 11:43:20'),
(5, 25, 32, 11, 5, 'attempt', 'quiz-screenshots/529ee2ef1b8d3a77cceeea2ae054b53595c8c451.png', 'image/png', 386498, '41b6cd69c75c058ec861fc2c26b9f1906433f9564686f8d331ad959e03f99502', '2026-12-12 11:43:25', '2026-12-12 11:43:25'),
(6, 25, 32, 11, 5, 'submit', 'quiz-screenshots/825ea4e9fbc8719c33f68f0faaafa1974c0e51e9.png', 'image/png', 354006, '105ef1e943941d6d84c9218e2624b6661891aae4901ff0eaa4cfe190334d1dac', '2026-12-12 11:43:29', '2026-12-12 11:43:29'),
(7, 26, 33, 20, 5, 'start', 'quiz-screenshots/9f24fd966444d03a1a131e0aa6b75a653fc6bf3f.png', 'image/png', 294180, 'a52091d97ff89d9754591246bcd2f0a95b1540f570ee2525565f570dad76ce1d', '2026-12-12 11:52:41', '2026-12-12 11:52:41'),
(8, 26, 33, 20, 5, 'attempt', 'quiz-screenshots/13272200cfa7d71e2e5cdea8f591ecabb24f93eb.png', 'image/png', 372893, '29d6d824a8ae15c45bfad2fd3e7f67d55b5f77a8f60c7090cc7da1bfb978dc92', '2026-12-12 11:52:43', '2026-12-12 11:52:43'),
(9, 26, 33, 20, 5, 'submit', 'quiz-screenshots/02386b54faf7e7c7ba2f6a6159b09ccd8d3157ed.png', 'image/png', 348350, '8c9df345950e45f870de74b55496fb072b26b7eea4d71c85f01d2ac0aa81dd72', '2026-12-12 11:53:05', '2026-12-12 11:53:05'),
(10, 27, 34, 20, 5, 'start', 'quiz-screenshots/132b22586e06d49e1b3ee796db79f1185077f670.png', 'image/png', 293064, 'e8edd8e148ba00661e954e28cc56fb2e8fa899ca4e4635d41b1fc7997cee5911', '2026-12-12 11:57:03', '2026-12-12 11:57:03'),
(11, 27, 34, 20, 5, 'attempt', 'quiz-screenshots/e74d50a07c84f98efd893903602c5e3e152db2cb.png', 'image/png', 319438, '4d062a1b7261bd7882764c73fc9baf7fc98f47a15dcff2080d2aae0c47142ea8', '2026-12-12 11:58:02', '2026-12-12 11:58:02'),
(12, 27, 34, 20, 5, 'attempt', 'quiz-screenshots/650b1057733b9b9e01cebf15c202e3af8c299cb4.png', 'image/png', 320109, 'e10dc6a81886552342aab879504fe6fcf4d5d2694934aae4d5966022301993e2', '2026-12-12 11:58:24', '2026-12-12 11:58:24'),
(13, 27, 34, 20, 5, 'submit', 'quiz-screenshots/cf8ea6caf0cce8918172eda1c47b6e5d88abb002.png', 'image/png', 300922, '0edd5d4e6cd5f4cd0aee3f820363302359e373e624ccfd39138d8d1fac9740a6', '2026-12-12 11:58:26', '2026-12-12 11:58:26'),
(14, 28, 35, 18, 5, 'start', 'quiz-screenshots/019165f7409d7f01660da82b8a1e7193e40cb155.png', 'image/png', 176797, '2cfee3c3f40e9a12245b1376dc5cc8bfe3901585f754bd1c00d7b4b834c4da4f', '2026-12-12 12:01:22', '2026-12-12 12:01:22'),
(15, 28, 35, 18, 5, 'attempt', 'quiz-screenshots/cfedd30477968a8ef1349eb607ada38ae5a9b8d1.png', 'image/png', 168785, '8180313e4d441da842bb9966bee9a3fb44a376facc2259f22e3e62f7cbee3f11', '2026-12-12 12:01:27', '2026-12-12 12:01:27'),
(16, 28, 35, 18, 5, 'attempt', 'quiz-screenshots/f5615b4e3bbd93d243335a491a95e6e7119341b8.png', 'image/png', 159831, '71c4ea7b53921c61f3485757d450565b21c762df93b8e123b2d8aea20b3b12ba', '2026-12-12 12:01:40', '2026-12-12 12:01:40'),
(17, 28, 35, 18, 5, 'attempt', 'quiz-screenshots/50ca18b4917fc100d90ba97f9c2afc1beb8be08a.png', 'image/png', 166935, '285180670e40fc4b52ea750595022a9b6b4f486be60bde816a1e39961a85c5a7', '2026-12-12 12:01:45', '2026-12-12 12:01:45'),
(18, 28, 35, 18, 5, 'attempt', 'quiz-screenshots/5c60b025604709f6ac8f8747fbc77aa04825c3a1.png', 'image/png', 168002, '01941a1eea9579ab64e731c98e9ab39b39af51d0dc210679ca2642f04616b8ab', '2026-12-12 12:01:48', '2026-12-12 12:01:48'),
(19, 28, 35, 18, 5, 'attempt', 'quiz-screenshots/ceebe93bd42f7a58dc1aec106ae53ceae16ef72d.png', 'image/png', 161327, 'ef234e3afe8d8ca625b5e98e95d5e99872242092fc2c90defadd86e42ed99f95', '2026-12-12 12:01:51', '2026-12-12 12:01:51'),
(20, 28, 35, 18, 5, 'submit', 'quiz-screenshots/22fbc90f8566f9e0596b09eb242eb030f81b8de0.png', 'image/png', 169222, 'be789a245ea4c323e83e923e420aab73f3d3419e993a41057683ebf7f755d695', '2026-12-12 12:01:54', '2026-12-12 12:01:54'),
(21, 29, 36, 19, 5, 'start', 'quiz-screenshots/4cfa2b2c9b540a8164d0ac5cb1835aad6d65d9a2.png', 'image/png', 413722, '2e221e0cd413f37c7139df1e412aa68432c8b8c5ad0ef84743ce08d494817b7e', '2026-12-27 14:04:05', '2026-12-27 14:04:05'),
(22, 29, 36, 19, 5, 'attempt', 'quiz-screenshots/daae7aff70708c99ca0dc8e4d7c05d799d1ba11b.png', 'image/png', 457741, 'dbca772d2476dbb78dee4bd0ef707bd1d8c86b066ae1425cfb0674510c10ae09', '2026-12-27 14:04:08', '2026-12-27 14:04:08'),
(23, 29, 36, 19, 5, 'attempt', 'quiz-screenshots/69db46afea9df87dac06329d680e1a848f198196.png', 'image/png', 477651, 'ba9450efa3789bd5905f140b1c59a99d838546cfb671a3d534520a085fd0d4b0', '2026-12-27 14:04:15', '2026-12-27 14:04:15'),
(24, 29, 36, 19, 5, 'attempt', 'quiz-screenshots/833c6b27b61f59a00071ff53e2aad4bc46aad100.png', 'image/png', 482291, '27eebcc64920038af1c862aa865331545aac0c6ddf09355ee51e029b303a1cee', '2026-12-27 14:04:25', '2026-12-27 14:04:25'),
(25, 29, 36, 19, 5, 'attempt', 'quiz-screenshots/9a399381e4447446c71a314528b03c3eacfa7eca.png', 'image/png', 454265, 'db0da9fc42efd58541843da413443ac15109fa651e2c909ae1abf8b46fed653e', '2026-12-27 14:04:35', '2026-12-27 14:04:35'),
(26, 29, 36, 19, 5, 'attempt', 'quiz-screenshots/f94b08159a5736291ad4d5360b222b34354aef13.png', 'image/png', 389232, 'e07039e5afc83452cd26e38ddcd0d39f4a74006d3b7a1df2a0fa9db74a67248d', '2026-12-27 14:04:40', '2026-12-27 14:04:40'),
(27, 29, 36, 19, 5, 'submit', 'quiz-screenshots/ed5cb78daca8518f084878693950961a5b1cc310.png', 'image/png', 471346, '900a20464847a78c3d63b1a52aa9446f8333085d4a9373870eb413d3ba6254f1', '2026-12-27 14:04:44', '2026-12-27 14:04:44'),
(28, 30, 37, 19, 5, 'start', 'quiz-screenshots/1840e9fb530ae9bb893eab959e2da3875ee6ac6b.png', 'image/png', 121323, '186962a706d877eb5b74189e833b6307ec5ee71c7c514374881f3665ef5d5b12', '2026-12-27 14:14:02', '2026-12-27 14:14:02'),
(29, 30, 37, 19, 5, 'attempt', 'quiz-screenshots/bf82874585ce9926dc8753a7f12bad3f9881e33c.png', 'image/png', 435248, '1120d1e940a3feb49756451127a6893a890d7f8448c8555c8c5d061b6d64238e', '2026-12-27 14:14:19', '2026-12-27 14:14:19'),
(30, 30, 37, 19, 5, 'attempt', 'quiz-screenshots/c2c10a91de2f69630f5456cca026fe2fe0dfafa9.png', 'image/png', 496869, '76ff7d6179331e99d173be0c089d7ae3017bbafdb5c5ddb70e5a657605f94813', '2026-12-27 14:14:25', '2026-12-27 14:14:25'),
(31, 30, 37, 19, 5, 'attempt', 'quiz-screenshots/5c64c6946c25b285b381e52585a3eabadf62b419.png', 'image/png', 460557, 'b2e013c9994b59c848808022c7e5a5b7fcb1c4ccb149446b788c74d685f8b936', '2026-12-27 14:14:33', '2026-12-27 14:14:33'),
(32, 30, 37, 19, 5, 'attempt', 'quiz-screenshots/0480b97b4451850e667df5a1a2109b21df0869a5.png', 'image/png', 421249, '762e356baf88b81a4b8ffe5165fbbe954cb535690f382ce80d8b6ec8909cb351', '2026-12-27 14:14:43', '2026-12-27 14:14:43'),
(33, 30, 37, 19, 5, 'attempt', 'quiz-screenshots/301468e0d9ae9cafe8324cce855aab9c52fd9956.png', 'image/png', 120687, '444b0f040a894e10e1bc20db2bf97414354d42b7ff00fa641e366a08a320c1f4', '2026-12-27 14:14:45', '2026-12-27 14:14:45'),
(34, 30, 37, 19, 5, 'attempt', 'quiz-screenshots/374e797198f84773790730dcbee906350eb1379a.png', 'image/png', 428612, 'b8e3693062ff446bc6bdce417c1db3e2374299f7452c1c20c1c8323570c83fce', '2026-12-27 14:14:49', '2026-12-27 14:14:49'),
(35, 30, 37, 19, 5, 'submit', 'quiz-screenshots/817ccc1a5e5264dc8d0933e10496bcec85ce14a4.png', 'image/png', 398055, '86c840ac9798fca8365748154c78d897836f383d7d4a3ae7f8fb4d37a37ccaf0', '2026-12-27 14:14:54', '2026-12-27 14:14:54'),
(36, 30, 37, 19, 5, 'submit', 'quiz-screenshots/de4a663648ea82a2e1911d8ffeca8c712fa37c98.png', 'image/png', 120474, '3dc7132211c7315dec9960c4c7b85c65fb3e2ad49b8378f7f7a8e99e73466591', '2026-12-27 14:14:54', '2026-12-27 14:14:54'),
(37, 31, 38, 19, 34, 'start', 'quiz-screenshots/8b7020542c76c9f4f20f6eeaa56e3c89ec19ad55.png', 'image/png', 427860, '2b771d896f21ecd565cddd2bee0c86c909ba393a8fcd41010e471897fc132f5c', '2026-12-27 14:56:05', '2026-12-27 14:56:05'),
(38, 31, 38, 19, 34, 'attempt', 'quiz-screenshots/e9da09a33a4bca2c3ff2e8cbe283a7ff5a9dd901.png', 'image/png', 542519, '5cb05cc19c51f50da4d72cf8c5f8cd9f9c190163bf8b763c84b287773c51e539', '2026-12-27 14:56:08', '2026-12-27 14:56:08'),
(39, 31, 38, 19, 34, 'submit', 'quiz-screenshots/89a148d7cedb5cb0b244afcecbe0ebccce7f8d25.png', 'image/png', 490290, '363a66727811a270a1b1a7995f3edb0a3687cbd9163c5f16f3f347a3b7b5d263', '2026-12-27 14:56:13', '2026-12-27 14:56:13'),
(40, 32, 39, 19, 34, 'start', 'quiz-screenshots/4ee4eed3c8041374f080977d5b9e632b96e54938.png', 'image/png', 425888, 'a99d3dd6d1680e9c6edb6de5b389075c02e6668063a9300a863472974395cc69', '2026-12-27 14:56:52', '2026-12-27 14:56:52'),
(41, 32, 39, 19, 34, 'attempt', 'quiz-screenshots/96f2c35c8081e7202aece7d57a48b0f4a2f89a64.png', 'image/png', 583109, '87e6667b4feefbd17a070d75e704b5a9b1d251ec53eb795750edb55f45c2a0d5', '2026-12-27 14:56:54', '2026-12-27 14:56:54'),
(42, 32, 39, 19, 34, 'attempt', 'quiz-screenshots/d1fbb43d369b6cddebbd3a8c21c21794e60fdc5c.png', 'image/png', 532088, '66fc59f91c8ab1c06942b5fd67417662b1c22e8ef729827c1ab359878484dfcd', '2026-12-27 14:56:59', '2026-12-27 14:56:59'),
(43, 32, 39, 19, 34, 'attempt', 'quiz-screenshots/28da664d06ffa8e0e5155c6c55b9c73f116ab638.png', 'image/png', 546177, 'b1c6ad251f45967fe62756e1f46f7ee583fbd5bef0fb21a7b3e946522766c2e0', '2026-12-27 14:57:05', '2026-12-27 14:57:05'),
(44, 32, 39, 19, 34, 'attempt', 'quiz-screenshots/a1d802c9c4b6fab37bbad5fc3e861398b47ceffc.png', 'image/png', 532782, '662b459a7d6afd86c426ec173da10778ef757897d20d1826a1a5fcd4c1d9c844', '2026-12-27 14:57:09', '2026-12-27 14:57:09'),
(45, 32, 39, 19, 34, 'attempt', 'quiz-screenshots/14eac44a6a99618812c852eb729346e5b18d6603.png', 'image/png', 546815, '81fb0e89a70932e5684172318c4d68905d360c8c5241e24768897aa0bc57d230', '2026-12-27 14:57:13', '2026-12-27 14:57:13'),
(46, 32, 39, 19, 34, 'submit', 'quiz-screenshots/ce13901c007223bdf3767f97bc8376a25f6d4542.png', 'image/png', 427445, '35cd9bd607ccb3e6841c216dceb1e87d71eaf0db5f59546da464d77ff1c7ebcf', '2026-12-27 14:57:17', '2026-12-27 14:57:17');

-- --------------------------------------------------------

--
-- Table structure for table `quiz_exam_security_events`
--

CREATE TABLE `quiz_exam_security_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `event_type` varchar(40) NOT NULL,
  `severity` enum('info','warning') NOT NULL DEFAULT 'info',
  `details` varchar(500) NOT NULL,
  `metadata_json` text DEFAULT NULL,
  `dedupe_key` char(64) NOT NULL,
  `state` enum('open','reviewed') NOT NULL DEFAULT 'open',
  `reviewed_by` int(11) DEFAULT NULL,
  `review_note` varchar(1000) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quiz_exam_security_events`
--

INSERT INTO `quiz_exam_security_events` (`id`, `attempt_id`, `quiz_id`, `user_id`, `event_type`, `severity`, `details`, `metadata_json`, `dedupe_key`, `state`, `reviewed_by`, `review_note`, `created_at`) VALUES
(1, 18, 11, 5, 'tab_hidden', 'warning', 'The browser reported that the examination page became hidden.', '{\"signal\":\"page_visibility\"}', 'c1a606f4b3e32fdd487009b456781b46528a4be535cf966f4c2fe22a2f4681bd', 'open', NULL, NULL, '2026-11-04 22:09:37'),
(2, 18, 11, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', '801e2d48f9d0ef22959d8ca9aa343f60998b2c43d013adbecb70758bf547b063', 'open', NULL, NULL, '2026-11-04 22:09:47'),
(3, 18, 11, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', '612f321fbc3e777b3e43c06cd22a83d3487aa84900b66a25f297ccf8d6eaf9fd', 'open', NULL, NULL, '2026-11-04 22:10:23'),
(4, 18, 11, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', 'eb26204fb2f89176037ac87e6d307f50abbdf8132191d3f1c46aba246dad2b24', 'open', NULL, NULL, '2026-11-04 22:10:29'),
(5, 18, 11, 5, 'tab_hidden', 'warning', 'The browser reported that the examination page became hidden.', '{\"signal\":\"page_visibility\"}', '5bc8a24d3cbab85f8ca6c284723f9f4ab65206661cfd9bf9414d3f48f0e74aba', 'open', NULL, NULL, '2026-11-04 22:10:45'),
(6, 18, 11, 5, 'tab_hidden', 'warning', 'The browser reported that the examination page became hidden.', '{\"signal\":\"page_visibility\"}', '0e372355c4865aeefe0fb4df0f99be167484a63ca4ad4162f0516219646986e8', 'open', NULL, NULL, '2026-11-04 22:10:49'),
(7, 18, 11, 5, 'tab_hidden', 'warning', 'The browser reported that the examination page became hidden.', '{\"signal\":\"page_visibility\"}', 'df1f45fbc2fac375c2198597b743b2fa79b11b18083245947dbb266053ebb809', 'open', NULL, NULL, '2026-11-04 22:10:53'),
(8, 18, 11, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', '037c4df29cbe9f74d359f9ef241f1f293939692634243ed280ed67d892e2765a', 'open', NULL, NULL, '2026-11-04 22:11:29'),
(9, 18, 11, 5, 'tab_hidden', 'warning', 'The browser reported that the examination page became hidden.', '{\"signal\":\"page_visibility\"}', '2eec1e0a75df772625fb6bd42601bce6ba28e6ba9e70172895847a36367b645a', 'open', NULL, NULL, '2026-11-04 22:11:33'),
(10, 18, 11, 5, 'tab_hidden', 'warning', 'The browser reported that the examination page became hidden.', '{\"signal\":\"page_visibility\"}', '081c2af369ed163bd82cd2a2b619e86433ccc9d265855ac897baa9244acfe59c', 'open', NULL, NULL, '2026-11-04 22:14:02'),
(11, 18, 11, 5, 'tab_hidden', 'warning', 'The browser reported that the examination page became hidden.', '{\"signal\":\"page_visibility\"}', '4096b740217320e81575e357160ece96d9572115fa3bf123a7cf405e2bac8acf', 'open', NULL, NULL, '2026-11-04 22:14:13'),
(12, 19, 11, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', 'c41d895ccff2fc9eaec8e77de4af11061e774a9089662ddfecb4bc064d887faf', 'open', NULL, NULL, '2026-11-04 23:52:27'),
(13, 19, 11, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', 'aa955858e9dbbb8a7da5abc9fe22ec663be96f6ff616fd30c0c342d4ea3a41d9', 'open', NULL, NULL, '2026-11-04 23:52:38'),
(14, 19, 11, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', 'afe5eb288aa37f7da69ef4ce4d08f0f7d4a4334fe6ab7cb7298ab7f8f1cb0061', 'open', NULL, NULL, '2026-11-04 23:52:47'),
(15, 19, 11, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', '4580288efd8f2d741633723fb1b964ffd173086c2420726efb041c090e4bb87b', 'open', NULL, NULL, '2026-11-04 23:52:52'),
(16, 20, 11, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', 'd4629dbd9ce675569c97c4fbda08a7584c3274fb2c0e73be9b4a8e57268f16a0', 'open', NULL, NULL, '2026-12-12 11:35:54'),
(17, 20, 11, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', '187852f83df8f175167b6c6913be0e21ee8c4a72583d66e29dce0360ab859ef7', 'open', NULL, NULL, '2026-12-12 11:35:59'),
(18, 21, 11, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', '2d261d797470323539894cb3d104ebf23cff0569056a56316d9f5a00b01b9995', 'open', NULL, NULL, '2026-12-12 11:36:20'),
(19, 21, 11, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', '34c30e781ab17cc992473f8968d769cd3a8f84b2bdc53a3f40917ab6ec89959a', 'open', NULL, NULL, '2026-12-12 11:36:38'),
(20, 22, 11, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', 'aeef5f79833113841f0bfede91323b34b57834e3edacb80e4ce006ea74b3091a', 'open', NULL, NULL, '2026-12-12 11:41:23'),
(21, 22, 11, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', '947163278102edb5bc3dfcbe0fad1f3cff9ea98d4e3650f3f7c816a6f9d9e687', 'open', NULL, NULL, '2026-12-12 11:41:29'),
(22, 23, 11, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', '794a81983e3949fff7c0c7ba0be849c200dc353dc3ad2633fef9ca225aa6994e', 'open', NULL, NULL, '2026-12-12 11:41:40'),
(23, 23, 11, 5, 'screen_share_denied', 'warning', 'Student denied or cancelled required screen-sharing permission before starting the quiz.', '{\"signal\":\"screen_share_monitor\"}', 'd52980b1adb16c1de3651196bb142b1fa76de768e74772a7c48443ae21a88b7a', 'open', NULL, NULL, '2026-12-12 11:41:42'),
(24, 23, 11, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', '4f0edf0dfe9d25372ab5537773a3efa4c74671cf1db0d18d98c734073c8a9176', 'open', NULL, NULL, '2026-12-12 11:41:49'),
(25, 24, 11, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', '3449aeecff8768f0356c37b26e365db147d2a7eeafda78e4877fef82124175ae', 'open', NULL, NULL, '2026-12-12 11:42:55'),
(26, 24, 11, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', 'ce91c4685245bbc592015d8b45b1509d78acd65fd8ab7f806382794f5334f0ba', 'open', NULL, NULL, '2026-12-12 11:42:58'),
(27, 25, 11, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', 'e95165816fee4607ea7570252d566b3688ab666811b3a455871c0193a9fa3058', 'open', NULL, NULL, '2026-12-12 11:43:16'),
(28, 26, 20, 5, 'webcam_denied', 'warning', 'Student did not grant webcam access or no camera was available during a webcam-proctored attempt.', '{\"signal\":\"webcam_monitor\"}', 'd2fa1e903f8387bca8bc5a85990d4f7a7c066292973bb1c2f536eb9b1f3637f4', 'open', NULL, NULL, '2026-12-12 11:52:33'),
(29, 26, 20, 5, 'window_blur', 'info', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', 'f0a52f4441fd0584e6ebe26f7fcf35000681baa2f712a79306d32ced4a17c3fc', 'open', NULL, NULL, '2026-12-12 11:52:46'),
(30, 26, 20, 5, 'window_blur', 'info', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', '748a5c2b6e7805ad682933f70c54ec0fda2d9af9d5438931f36ee7e8e8d0c09c', 'open', NULL, NULL, '2026-12-12 11:53:01'),
(31, 27, 20, 5, 'webcam_denied', 'warning', 'Student did not grant webcam access or no camera was available during a webcam-proctored attempt.', '{\"signal\":\"webcam_monitor\"}', '73a143fac84ad916b03f3e5ee005b2ba2ab15f229214ea0922146179123337fc', 'open', NULL, NULL, '2026-12-12 11:56:03'),
(32, 27, 20, 5, 'webcam_denied', 'warning', 'Student did not grant webcam access or no camera was available during a webcam-proctored attempt.', '{\"signal\":\"webcam_monitor\"}', '28c00202c7192e40def2f466f199d3bae7b3b6e2f51d2d1ea3a070dcf0f89700', 'open', NULL, NULL, '2026-12-12 11:56:17'),
(33, 27, 20, 5, 'webcam_denied', 'warning', 'Student did not grant webcam access or no camera was available during a webcam-proctored attempt.', '{\"signal\":\"webcam_monitor\"}', '050a458d7e758a5821bdec350f1fbd6b372c99a1dec61b522baf14a6a4d4be5e', 'open', NULL, NULL, '2026-12-12 11:56:28'),
(35, 27, 20, 5, 'webcam_denied', 'warning', 'Student did not grant webcam access or no camera was available during a webcam-proctored attempt.', '{\"signal\":\"webcam_monitor\"}', 'ea5cd127cbff6f1c5b49bbc339972d9ef8f9baaf51f0b50335c1bb69ed16e5fb', 'open', NULL, NULL, '2026-12-12 11:56:31'),
(37, 27, 20, 5, 'webcam_denied', 'warning', 'Student did not grant webcam access or no camera was available during a webcam-proctored attempt.', '{\"signal\":\"webcam_monitor\"}', '12d02ed6c68f4b505b3c1370145fe0f3ecba890af7804737ed39a4247f2b05de', 'open', NULL, NULL, '2026-12-12 11:56:37'),
(40, 27, 20, 5, 'webcam_denied', 'warning', 'Student did not grant webcam access or no camera was available during a webcam-proctored attempt.', '{\"signal\":\"webcam_monitor\"}', '2e6693c8ab86b1194fbf89a0b550611ae14f0326f6853867919fce08a7eedc72', 'open', NULL, NULL, '2026-12-12 11:57:06'),
(42, 27, 20, 5, 'webcam_denied', 'warning', 'Student did not grant webcam access or no camera was available during a webcam-proctored attempt.', '{\"signal\":\"webcam_monitor\"}', 'ed3dfc89440743693c773484e41e722763a17c22880a00070113ceaf89d8b672', 'open', NULL, NULL, '2026-12-12 11:57:09'),
(43, 27, 20, 5, 'window_blur', 'info', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', 'f4fb4458b5a91498b3dc8a09ec87dea39cf0426b88997df5bc77a157f1b4e49c', 'open', NULL, NULL, '2026-12-12 11:57:10'),
(44, 27, 20, 5, 'window_blur', 'info', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', '2c3460945b1da5f4a97fffa5e554e57cee32a6db795ee0c6e1423e1b806fe861', 'open', NULL, NULL, '2026-12-12 11:57:14'),
(45, 27, 20, 5, 'webcam_denied', 'warning', 'Student did not grant webcam access or no camera was available during a webcam-proctored attempt.', '{\"signal\":\"webcam_monitor\"}', 'd290e974a727a4ef3d80ca3ec5e5448ee27a0df1fd233eee96c4b469addf495e', 'open', NULL, NULL, '2026-12-12 11:57:32'),
(46, 27, 20, 5, 'window_blur', 'warning', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', 'fb888782c48c96ed046f7bfc7859955c77ae8d643729de47145072e63ef8cc59', 'open', NULL, NULL, '2026-12-12 11:57:34'),
(47, 28, 18, 5, 'window_blur', 'info', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', '3c85b2558256c35ab68244d998a0f6196d9f44a3f5ab9b928daf584607fb4748', 'open', NULL, NULL, '2026-12-12 12:01:34'),
(48, 28, 18, 5, 'window_blur', 'info', 'The browser reported that the examination window lost focus while still visible.', '{\"signal\":\"window_blur\"}', '7da7c8f7cc3d4ec749cb042d80572fd0058539afdec2f28c2d77fbb34ac157e1', 'open', NULL, NULL, '2026-12-12 12:01:37'),
(49, 29, 19, 5, 'webcam_denied', 'warning', 'Student did not grant webcam access or no camera was available during a webcam-proctored attempt.', '{\"signal\":\"webcam_monitor\"}', 'd33119221f50d8771061e8fc533b4990ee0d419372bf5a7321eebfe4ddc8a7e8', 'open', NULL, NULL, '2026-12-27 14:03:53'),
(50, 31, 19, 34, 'webcam_denied', 'warning', 'Student did not grant webcam access or no camera was available during a webcam-proctored attempt.', '{\"signal\":\"webcam_monitor\"}', '55998f16bce8b6e9cf9092a53693afc43e825bfa5e8199872403fe751d84b7f1', 'open', NULL, NULL, '2026-12-27 14:55:59'),
(51, 32, 19, 34, 'webcam_denied', 'warning', 'Student did not grant webcam access or no camera was available during a webcam-proctored attempt.', '{\"signal\":\"webcam_monitor\"}', '50a49b45574ebb2b3fb6641a62fcf3c379d2376bc6d0a9e8e82ba30fba5053de', 'open', NULL, NULL, '2026-12-27 14:56:40'),
(52, 37, 21, 60, 'tab_hidden', 'info', 'Browser tab switched away from exam window.', '{\"tab_switches\":1,\"source\":\"proctor_v2\"}', '898d340ca3cb489732937173fdb88e6f20fdbd7e3d925c8bb7e420da82f149d1', 'reviewed', 30, 'Reviewed during exam audit; logged with warning.', '2024-10-16 14:20:00'),
(53, 42, 22, 36, 'tab_hidden', 'info', 'Browser tab switched away from exam window.', '{\"tab_switches\":1,\"source\":\"proctor_v2\"}', '05a8d23bc8ed46e926e23fd93240ce86007159af4e3d8dbe159ebd2acca2217f', 'reviewed', 30, 'Reviewed during exam audit; logged with warning.', '2025-03-05 16:40:00'),
(54, 52, 24, 67, 'screen_share_denied', 'warning', 'Screen share prompt dismissed or ended mid-quiz.', '{\"tab_switches\":2,\"source\":\"proctor_v2\"}', 'c7e7ca936755afd005ef337ed739c149fbc1d9d6f7de5a6c1eaf93fd5cd23046', 'reviewed', 30, 'Reviewed during exam audit; logged with warning.', '2025-10-28 16:30:00'),
(55, 56, 25, 35, 'tab_hidden', 'info', 'Browser tab switched away from exam window.', '{\"tab_switches\":1,\"source\":\"proctor_v2\"}', '13c6417a222f0a8d00524f5cea049a502d3eb47fd9cd2fcc26a53ae23a489382', 'reviewed', 30, 'Reviewed during exam audit; logged with warning.', '2025-11-19 11:30:00'),
(56, 63, 26, 60, 'tab_hidden', 'info', 'Browser tab switched away from exam window.', '{\"tab_switches\":1,\"source\":\"proctor_v2\"}', '4c3323676612357823a7da2a3d2784b8328a03728886d488ecc8aaa73234cfa0', 'reviewed', 30, 'Reviewed during exam audit; logged with warning.', '2026-03-13 11:05:00'),
(57, 67, 24, 68, 'motion_detected', 'warning', 'Webcam motion detector flagged repeated movement during active exam.', '{\"tab_switches\":3,\"source\":\"proctor_v2\"}', 'ed33f8d4ae9b51298fda5b76544ce3a36aa067af40a6b8eb3df20369919c9e7e', 'reviewed', 30, 'Reviewed during exam audit; logged with warning.', '2026-04-14 10:45:00'),
(58, 68, 25, 67, 'screen_share_denied', 'warning', 'Screen share prompt dismissed or ended mid-quiz.', '{\"tab_switches\":2,\"source\":\"proctor_v2\"}', 'cc7ffb8b4bd79bc325b19c68b92c019d714f628e0dcdcda531e6b1e3d8efddce', 'reviewed', 30, 'Reviewed during exam audit; logged with warning.', '2026-05-08 15:50:00'),
(59, 75, 30, 60, 'tab_hidden', 'info', 'Browser tab switched away from exam window.', '{\"tab_switches\":1,\"source\":\"proctor_v2\"}', '35a7a7810f409808c8c2f5b373e66770a4ec1dd54b6bc75a69f02a9894bd4d4f', 'reviewed', 30, 'Reviewed during exam audit; logged with warning.', '2026-11-09 11:00:00'),
(60, 77, 30, 7, 'screen_share_denied', 'warning', 'Screen share prompt dismissed or ended mid-quiz.', '{\"tab_switches\":2,\"source\":\"proctor_v2\"}', '9c78892043b819ee7308a22af1233649e379f893de997a0ddff2278094282833', 'reviewed', 30, 'Reviewed during exam audit; logged with warning.', '2026-11-11 10:50:00');

-- --------------------------------------------------------

--
-- Table structure for table `quiz_result_reports`
--

CREATE TABLE `quiz_result_reports` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `result_id` int(11) NOT NULL,
  `report_path` varchar(255) NOT NULL,
  `student_email_sent_at` datetime DEFAULT NULL,
  `teacher_email_sent_at` datetime DEFAULT NULL,
  `last_error` varchar(1000) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quiz_result_reports`
--

INSERT INTO `quiz_result_reports` (`id`, `result_id`, `report_path`, `student_email_sent_at`, `teacher_email_sent_at`, `last_error`, `created_at`, `updated_at`) VALUES
(1, 9, 'quiz-reports/quiz-result-9.html', '2026-12-12 11:02:10', NULL, 'No teacher-role account is assigned to this quiz/class.', '2026-12-12 11:02:04', '2026-12-12 11:02:10'),
(2, 26, 'quiz-reports/quiz-result-26.html', '2026-12-12 11:35:42', NULL, NULL, '2026-12-12 11:35:37', '2026-12-12 11:35:42'),
(3, 27, 'quiz-reports/quiz-result-27.html', NULL, NULL, 'Student email: Gmail SMTP is not configured. Open Admin > Email Settings to configure SMTP credentials.', '2026-12-12 11:35:59', '2026-12-12 11:35:59'),
(4, 28, 'quiz-reports/quiz-result-28.html', '2026-12-12 11:36:43', NULL, NULL, '2026-12-12 11:36:38', '2026-12-12 11:36:43'),
(5, 29, 'quiz-reports/quiz-result-29.html', NULL, NULL, 'Student email: Gmail SMTP is not configured. Open Admin > Email Settings to configure SMTP credentials.', '2026-12-12 11:41:29', '2026-12-12 11:41:29'),
(6, 30, 'quiz-reports/quiz-result-30.html', NULL, NULL, 'Student email: Gmail SMTP is not configured. Open Admin > Email Settings to configure SMTP credentials.', '2026-12-12 11:41:49', '2026-12-12 11:41:49'),
(7, 31, 'quiz-reports/quiz-result-31.html', NULL, NULL, 'Student email: Gmail SMTP is not configured. Open Admin > Email Settings to configure SMTP credentials.', '2026-12-12 11:42:58', '2026-12-12 11:42:58'),
(8, 32, 'quiz-reports/quiz-result-32.html', '2026-12-12 11:43:35', NULL, NULL, '2026-12-12 11:43:30', '2026-12-12 11:43:35'),
(9, 33, 'quiz-reports/quiz-result-33.html', '2026-12-12 11:53:11', NULL, NULL, '2026-12-12 11:53:06', '2026-12-12 11:53:11'),
(10, 34, 'quiz-reports/quiz-result-34.html', '2026-12-12 11:58:32', NULL, NULL, '2026-12-12 11:58:26', '2026-12-12 11:58:32'),
(11, 35, 'quiz-reports/quiz-result-35.html', '2026-12-12 12:02:03', NULL, NULL, '2026-12-12 12:01:59', '2026-12-12 12:02:03'),
(12, 36, 'quiz-reports/quiz-result-36.html', '2026-12-27 14:04:54', NULL, NULL, '2026-12-27 14:04:49', '2026-12-27 14:04:54'),
(13, 37, 'quiz-reports/quiz-result-37.html', '2026-12-27 14:15:05', NULL, NULL, '2026-12-27 14:15:00', '2026-12-27 14:15:05'),
(14, 38, 'quiz-reports/quiz-result-38.html', '2026-12-27 14:56:20', NULL, NULL, '2026-12-27 14:56:13', '2026-12-27 14:56:20'),
(15, 39, 'quiz-reports/quiz-result-39.html', '2026-12-27 14:57:23', NULL, NULL, '2026-12-27 14:57:18', '2026-12-27 14:57:23'),
(16, 40, 'quiz-reports/result_40.html', '2024-10-14 10:17:00', '2024-10-14 10:17:00', NULL, '2024-10-14 10:15:00', '2024-10-14 10:17:00'),
(17, 41, 'quiz-reports/result_41.html', '2024-11-22 10:27:00', NULL, NULL, '2024-11-22 10:25:00', '2024-11-22 10:27:00'),
(18, 42, 'quiz-reports/result_42.html', '2024-10-15 11:07:00', NULL, NULL, '2024-10-15 11:05:00', '2024-10-15 11:07:00'),
(19, 43, 'quiz-reports/result_43.html', '2024-10-16 09:42:00', '2024-10-16 09:42:00', NULL, '2024-10-16 09:40:00', '2024-10-16 09:42:00'),
(20, 44, 'quiz-reports/result_44.html', '2024-10-16 14:22:00', NULL, NULL, '2024-10-16 14:20:00', '2024-10-16 14:22:00'),
(21, 45, 'quiz-reports/result_45.html', '2025-02-20 11:12:00', NULL, NULL, '2025-02-20 11:10:00', '2025-02-20 11:12:00'),
(22, 46, 'quiz-reports/result_46.html', '2025-02-21 15:32:00', '2025-02-21 15:32:00', NULL, '2025-02-21 15:30:00', '2025-02-21 15:32:00'),
(23, 47, 'quiz-reports/result_47.html', '2025-02-22 10:07:00', NULL, NULL, '2025-02-22 10:05:00', '2025-02-22 10:07:00'),
(24, 48, 'quiz-reports/result_48.html', '2025-03-04 12:17:00', NULL, NULL, '2025-03-04 12:15:00', '2025-03-04 12:17:00'),
(25, 49, 'quiz-reports/result_49.html', '2025-03-05 16:42:00', '2025-03-05 16:42:00', NULL, '2025-03-05 16:40:00', '2025-03-05 16:42:00'),
(26, 50, 'quiz-reports/result_50.html', '2025-04-11 10:32:00', NULL, NULL, '2025-04-11 10:30:00', '2025-04-11 10:32:00'),
(27, 51, 'quiz-reports/result_51.html', '2025-05-09 11:02:00', NULL, NULL, '2025-05-09 11:00:00', '2025-05-09 11:02:00'),
(28, 52, 'quiz-reports/result_52.html', '2025-06-03 10:22:00', '2025-06-03 10:22:00', NULL, '2025-06-03 10:20:00', '2025-06-03 10:22:00'),
(29, 53, 'quiz-reports/result_53.html', '2025-08-18 11:02:00', NULL, NULL, '2025-08-18 11:00:00', '2025-08-18 11:02:00'),
(30, 54, 'quiz-reports/result_54.html', '2025-08-19 10:12:00', NULL, NULL, '2025-08-19 10:10:00', '2025-08-19 10:12:00'),
(31, 55, 'quiz-reports/result_55.html', '2025-09-27 10:32:00', '2025-09-27 10:32:00', NULL, '2025-09-27 10:30:00', '2025-09-27 10:32:00'),
(32, 56, 'quiz-reports/result_56.html', '2025-09-28 14:02:00', NULL, NULL, '2025-09-28 14:00:00', '2025-09-28 14:02:00'),
(33, 57, 'quiz-reports/result_57.html', '2025-10-05 11:22:00', NULL, NULL, '2025-10-05 11:20:00', '2025-10-05 11:22:00'),
(34, 58, 'quiz-reports/result_58.html', '2025-10-24 10:47:00', '2025-10-24 10:47:00', NULL, '2025-10-24 10:45:00', '2025-10-24 10:47:00'),
(35, 59, 'quiz-reports/result_59.html', '2025-10-28 16:32:00', NULL, NULL, '2025-10-28 16:30:00', '2025-10-28 16:32:00'),
(36, 60, 'quiz-reports/result_60.html', '2025-11-16 14:22:00', NULL, NULL, '2025-11-16 14:20:00', '2025-11-16 14:22:00'),
(37, 61, 'quiz-reports/result_61.html', '2025-11-17 15:12:00', '2025-11-17 15:12:00', NULL, '2025-11-17 15:10:00', '2025-11-17 15:12:00'),
(38, 62, 'quiz-reports/result_62.html', '2025-11-18 10:02:00', NULL, NULL, '2025-11-18 10:00:00', '2025-11-18 10:02:00'),
(39, 63, 'quiz-reports/result_63.html', '2025-11-19 11:32:00', NULL, NULL, '2025-11-19 11:30:00', '2025-11-19 11:32:00'),
(40, 64, 'quiz-reports/result_64.html', '2026-02-07 11:17:00', '2026-02-07 11:17:00', NULL, '2026-02-07 11:15:00', '2026-02-07 11:17:00'),
(41, 65, 'quiz-reports/result_65.html', '2026-02-08 14:32:00', NULL, NULL, '2026-02-08 14:30:00', '2026-02-08 14:32:00'),
(42, 66, 'quiz-reports/result_66.html', '2026-02-09 09:42:00', NULL, NULL, '2026-02-09 09:40:00', '2026-02-09 09:42:00'),
(43, 67, 'quiz-reports/result_67.html', '2026-02-10 10:52:00', '2026-02-10 10:52:00', NULL, '2026-02-10 10:50:00', '2026-02-10 10:52:00'),
(44, 68, 'quiz-reports/result_68.html', '2026-03-12 10:17:00', NULL, NULL, '2026-03-12 10:15:00', '2026-03-12 10:17:00'),
(45, 69, 'quiz-reports/result_69.html', '2026-03-12 10:37:00', NULL, NULL, '2026-03-12 10:35:00', '2026-03-12 10:37:00'),
(46, 70, 'quiz-reports/result_70.html', '2026-03-13 11:07:00', '2026-03-13 11:07:00', NULL, '2026-03-13 11:05:00', '2026-03-13 11:07:00'),
(47, 71, 'quiz-reports/result_71.html', '2026-03-21 10:22:00', NULL, NULL, '2026-03-21 10:20:00', '2026-03-21 10:22:00'),
(48, 72, 'quiz-reports/result_72.html', '2026-03-21 11:02:00', NULL, NULL, '2026-03-21 11:00:00', '2026-03-21 11:02:00'),
(49, 73, 'quiz-reports/result_73.html', '2026-03-22 14:17:00', '2026-03-22 14:17:00', NULL, '2026-03-22 14:15:00', '2026-03-22 14:17:00'),
(50, 74, 'quiz-reports/result_74.html', '2026-04-14 10:47:00', NULL, NULL, '2026-04-14 10:45:00', '2026-04-14 10:47:00'),
(51, 75, 'quiz-reports/result_75.html', '2026-05-08 15:52:00', NULL, NULL, '2026-05-08 15:50:00', '2026-05-08 15:52:00'),
(52, 76, 'quiz-reports/result_76.html', '2026-06-02 10:17:00', '2026-06-02 10:17:00', NULL, '2026-06-02 10:15:00', '2026-06-02 10:17:00'),
(53, 77, 'quiz-reports/result_77.html', '2026-08-24 10:22:00', NULL, NULL, '2026-08-24 10:20:00', '2026-08-24 10:22:00'),
(54, 78, 'quiz-reports/result_78.html', '2026-08-26 11:32:00', NULL, NULL, '2026-08-26 11:30:00', '2026-08-26 11:32:00'),
(55, 79, 'quiz-reports/result_79.html', '2026-09-18 14:12:00', '2026-09-18 14:12:00', NULL, '2026-09-18 14:10:00', '2026-09-18 14:12:00'),
(56, 80, 'quiz-reports/result_80.html', '2026-09-22 10:42:00', NULL, NULL, '2026-09-22 10:40:00', '2026-09-22 10:42:00'),
(57, 81, 'quiz-reports/result_81.html', '2026-11-08 10:27:00', NULL, NULL, '2026-11-08 10:25:00', '2026-11-08 10:27:00'),
(58, 82, 'quiz-reports/result_82.html', '2026-11-09 11:02:00', '2026-11-09 11:02:00', NULL, '2026-11-09 11:00:00', '2026-11-09 11:02:00'),
(59, 83, 'quiz-reports/result_83.html', '2026-11-10 15:17:00', NULL, NULL, '2026-11-10 15:15:00', '2026-11-10 15:17:00'),
(60, 84, 'quiz-reports/result_84.html', '2026-11-11 10:52:00', NULL, NULL, '2026-11-11 10:50:00', '2026-11-11 10:52:00'),
(61, 85, 'quiz-reports/result_85.html', '2026-12-03 09:42:00', '2026-12-03 09:42:00', NULL, '2026-12-03 09:40:00', '2026-12-03 09:42:00'),
(62, 86, 'quiz-reports/result_86.html', '2026-12-04 14:22:00', NULL, NULL, '2026-12-04 14:20:00', '2026-12-04 14:22:00'),
(63, 87, 'quiz-reports/result_87.html', '2026-12-12 10:17:00', NULL, NULL, '2026-12-12 10:15:00', '2026-12-12 10:17:00'),
(64, 88, 'quiz-reports/result_88.html', '2026-12-15 16:07:00', '2026-12-15 16:07:00', NULL, '2026-12-15 16:05:00', '2026-12-15 16:07:00'),
(65, 89, 'quiz-reports/result_89.html', '2026-12-16 11:27:00', NULL, NULL, '2026-12-16 11:25:00', '2026-12-16 11:27:00'),
(66, 90, 'quiz-reports/result_90.html', '2026-12-20 12:12:00', NULL, NULL, '2026-12-20 12:10:00', '2026-12-20 12:12:00'),
(67, 91, 'quiz-reports/result_91.html', '2026-12-22 15:42:00', '2026-12-22 15:42:00', NULL, '2026-12-22 15:40:00', '2026-12-22 15:42:00');

-- --------------------------------------------------------

--
-- Table structure for table `results`
--

CREATE TABLE `results` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `user_email` varchar(100) DEFAULT NULL,
  `quiz_title` varchar(255) DEFAULT NULL,
  `total_questions` int(11) NOT NULL,
  `correct_answers` int(11) NOT NULL,
  `score` int(11) NOT NULL,
  `total_marks` int(11) NOT NULL,
  `percentage` float NOT NULL,
  `status` enum('PASS','FAIL') NOT NULL,
  `time_spent_minutes` int(11) DEFAULT NULL,
  `submit_source` enum('auto','manual','timeout') DEFAULT 'manual',
  `device_info` varchar(50) DEFAULT NULL,
  `browser_name` varchar(100) DEFAULT NULL,
  `attempted_at` datetime NOT NULL DEFAULT current_timestamp(),
  `submit_reason` varchar(30) DEFAULT 'manual',
  `tab_switch_count` int(11) NOT NULL DEFAULT 0,
  `negative_marks` decimal(8,2) NOT NULL DEFAULT 0.00,
  `answers_approved` tinyint(1) NOT NULL DEFAULT 0,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `is_reviewed` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `results`
--

INSERT INTO `results` (`id`, `user_id`, `quiz_id`, `user_email`, `quiz_title`, `total_questions`, `correct_answers`, `score`, `total_marks`, `percentage`, `status`, `time_spent_minutes`, `submit_source`, `device_info`, `browser_name`, `attempted_at`, `submit_reason`, `tab_switch_count`, `negative_marks`, `answers_approved`, `approved_by`, `approved_at`, `is_reviewed`) VALUES
(1, 3, 2, 'joshiharsh1974@gmail.com', 'python', 5, 1, 0, 20, 0, 'FAIL', 1, 'manual', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-09-12 16:01:41', 'manual', 0, 0.00, 1, 2, '2026-09-13 11:33:00', 0),
(2, 3, 3, 'joshiharsh1974@gmail.com', 'java', 5, 1, 1, 5, 20, 'FAIL', 22, 'auto', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-09-13 11:06:09', 'manual', 0, 0.00, 1, 2, '2026-09-13 11:32:56', 0),
(3, 3, 4, 'joshiharsh1974@gmail.com', 'Python', 5, 0, -5, 10, -50, 'FAIL', 4, 'auto', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-09-13 11:16:03', 'manual', 0, 0.00, 1, 2, '2026-09-13 11:32:55', 1),
(4, 3, 5, 'joshiharsh1974@gmail.com', 'iot', 5, 1, 1, 5, 20, 'FAIL', 2, 'manual', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-09-13 11:31:00', 'manual', 0, 0.00, 1, 2, '2026-09-13 11:32:06', 1),
(5, 3, 6, 'joshiharsh1974@gmail.com', 'Pyton', 2, 2, 2, 2, 100, 'PASS', 2, 'manual', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-09-13 15:08:29', 'manual', 0, 0.00, 1, 2, '2026-09-13 15:08:53', 1),
(7, 7, 9, 'bibekchavda@gmail.com', 'DisabledExam 451d143d', 5, 0, 0, 20, 0, 'FAIL', 15, 'timeout', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-10-29 18:35:50', 'manual', 0, 0.00, 1, NULL, NULL, 1),
(8, 7, 7, 'bibekchavda@gmail.com', 'CHASM', 5, 0, 0, 5, 0, 'FAIL', 30, 'timeout', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-10-29 18:36:23', 'manual', 6, 0.00, 0, NULL, NULL, 0),
(9, 7, 7, 'bibekchavda@gmail.com', 'CHASM', 5, 2, 2, 5, 40, 'PASS', 4, 'manual', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-10-29 18:40:02', 'manual', 3, 0.00, 0, NULL, NULL, 0),
(13, 5, 11, 'harsh.joshi1911@gmail.com', 'Software Testing', 5, 1, 3, 15, 20, 'FAIL', 30, 'timeout', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-11-04 23:52:15', 'manual', 0, 0.00, 0, NULL, NULL, 1),
(20, 38, 16, 'kabir.student@quizcraft.test', 'PHP & MySQL Fundamentals', 5, 5, 5, 5, 100, 'PASS', 6, 'manual', NULL, NULL, '2026-12-11 18:22:19', 'manual', 0, 0.00, 1, 1, '2026-12-11 18:22:19', 1),
(21, 39, 16, 'ananya.student@quizcraft.test', 'PHP & MySQL Fundamentals', 5, 4, 4, 5, 80, 'PASS', 6, 'manual', NULL, NULL, '2026-12-11 18:22:19', 'manual', 0, 0.00, 1, 1, '2026-12-11 18:22:19', 1),
(22, 40, 16, 'vivaan.student@quizcraft.test', 'PHP & MySQL Fundamentals', 5, 1, 1, 5, 20, 'FAIL', 6, 'manual', NULL, NULL, '2026-12-11 18:22:19', 'manual', 0, 0.00, 1, 1, '2026-12-11 18:22:19', 1),
(23, 36, 17, 'rohan.student@quizcraft.test', 'DBMS & SQL Mastery', 5, 4, 4, 5, 80, 'PASS', 6, 'manual', NULL, NULL, '2026-12-11 18:22:19', 'manual', 0, 0.00, 1, 1, '2026-12-11 18:22:19', 1),
(24, 37, 17, 'meera.student@quizcraft.test', 'DBMS & SQL Mastery', 5, 5, 5, 5, 100, 'PASS', 6, 'manual', NULL, NULL, '2026-12-11 18:22:19', 'manual', 0, 0.00, 1, 1, '2026-12-11 18:22:19', 1),
(25, 34, 18, 'aarav.student@quizcraft.test', 'C Programming Basics', 5, 4, 4, 5, 80, 'PASS', 6, 'manual', NULL, NULL, '2026-12-11 18:22:19', 'manual', 0, 0.00, 1, 1, '2026-12-11 18:22:19', 1),
(26, 5, 11, 'harsh.joshi1911@gmail.com', 'Software Testing', 5, 0, 0, 15, 0, 'FAIL', 30, 'timeout', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-12-12 11:35:37', 'manual', 4, 0.00, 1, NULL, NULL, 1),
(27, 5, 11, 'harsh.joshi1911@gmail.com', 'Software Testing', 5, 0, 0, 15, 0, 'FAIL', 1, 'auto', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-12-12 11:35:59', 'manual', 2, 0.00, 1, NULL, NULL, 1),
(28, 5, 11, 'harsh.joshi1911@gmail.com', 'Software Testing', 5, 0, 0, 15, 0, 'FAIL', 1, 'auto', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-12-12 11:36:38', 'manual', 2, 0.00, 1, NULL, NULL, 1),
(29, 5, 11, 'harsh.joshi1911@gmail.com', 'Software Testing', 5, 0, 0, 15, 0, 'FAIL', 1, 'auto', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-12-12 11:41:29', 'manual', 2, 0.00, 1, NULL, NULL, 1),
(30, 5, 11, 'harsh.joshi1911@gmail.com', 'Software Testing', 5, 0, 0, 15, 0, 'FAIL', 1, 'auto', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-12-12 11:41:49', 'manual', 2, 0.00, 1, NULL, NULL, 1),
(31, 5, 11, 'harsh.joshi1911@gmail.com', 'Software Testing', 5, 0, 0, 15, 0, 'FAIL', 1, 'auto', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-12-12 11:42:58', 'manual', 2, 0.00, 1, NULL, NULL, 1),
(32, 5, 11, 'harsh.joshi1911@gmail.com', 'Software Testing', 5, 0, 0, 15, 0, 'FAIL', 1, 'manual', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-12-12 11:43:29', 'manual', 1, 0.00, 1, NULL, NULL, 1),
(33, 5, 20, 'harsh.joshi1911@gmail.com', 'Genaral Konowldege', 2, 0, 0, 10, 0, 'FAIL', 1, 'manual', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-12-12 11:53:06', 'manual', 2, 0.00, 1, 15, '2026-12-12 11:54:36', 1),
(34, 5, 20, 'harsh.joshi1911@gmail.com', 'Genaral Konowldege', 2, 0, 0, 10, 0, 'FAIL', 3, 'manual', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-12-12 11:58:26', 'manual', 3, 0.00, 0, NULL, NULL, 0),
(35, 5, 18, 'harsh.joshi1911@gmail.com', 'C Programming Basics', 5, 2, 2, 5, 40, 'PASS', 1, 'manual', 'session', 'Mozilla/5.0 (Linux; Android 16; Pixel 10) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-12-12 12:01:54', 'manual', 2, 0.00, 1, NULL, NULL, 1),
(36, 5, 19, 'harsh.joshi1911@gmail.com', 'Software Testing', 5, 2, 6, 15, 40, 'PASS', 1, 'manual', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-12-27 14:04:44', 'manual', 0, 0.00, 0, NULL, NULL, 0),
(37, 5, 19, 'harsh.joshi1911@gmail.com', 'Software Testing', 5, 2, 6, 15, 40, 'PASS', 2, 'manual', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-12-27 14:14:54', 'manual', 0, 0.00, 0, NULL, NULL, 0),
(38, 34, 19, 'aarav.student@quizcraft.test', 'Software Testing', 5, 1, 3, 15, 20, 'FAIL', 1, 'manual', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-12-27 14:56:13', 'manual', 0, 0.00, 0, NULL, NULL, 0),
(39, 34, 19, 'aarav.student@quizcraft.test', 'Software Testing', 5, 0, 0, 15, 0, 'FAIL', 1, 'manual', 'session', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)', '2026-12-27 14:57:18', 'manual', 0, 0.00, 0, NULL, NULL, 0),
(40, 63, 21, 'parth.alumni25@quizcraft.test', 'C Programming Basics (2024-25 Archive)', 5, 5, 25, 25, 100, 'PASS', 11, 'manual', 'Desktop', 'Chrome 129', '2024-10-14 10:15:00', 'manual', 0, 0.00, 1, 30, '2024-10-14 12:15:00', 1),
(41, 64, 23, 'krutika.alumni25@quizcraft.test', 'Engineering Mechanics Final (2024-25)', 5, 4, 20, 25, 80, 'PASS', 18, 'manual', 'Desktop', 'Edge 129', '2024-11-22 10:25:00', 'manual', 0, 0.00, 1, 30, '2024-11-22 12:25:00', 1),
(42, 65, 21, 'nikhil.alumni26@quizcraft.test', 'C Programming Basics (2024-25 Archive)', 5, 4, 20, 25, 80, 'PASS', 13, 'manual', 'Desktop', 'Chrome 130', '2024-10-15 11:05:00', 'manual', 0, 0.00, 1, 30, '2024-10-15 13:05:00', 1),
(43, 59, 21, 'krishna.sem5@quizcraft.test', 'C Programming Basics (2024-25 Archive)', 5, 5, 25, 25, 100, 'PASS', 9, 'manual', 'Desktop', 'Chrome 130', '2024-10-16 09:40:00', 'manual', 0, 0.00, 1, 30, '2024-10-16 11:40:00', 1),
(44, 60, 21, 'vivek.sem5@quizcraft.test', 'C Programming Basics (2024-25 Archive)', 5, 4, 20, 25, 80, 'PASS', 14, 'manual', 'Laptop', 'Firefox 131', '2024-10-16 14:20:00', 'manual', 1, 0.00, 1, 30, '2024-10-16 16:20:00', 1),
(45, 63, 22, 'parth.alumni25@quizcraft.test', 'SQL & Normalization Fundamentals (2024-25)', 5, 5, 25, 25, 100, 'PASS', 16, 'manual', 'Desktop', 'Chrome 132', '2025-02-20 11:10:00', 'manual', 0, 0.00, 1, 30, '2025-02-20 13:10:00', 1),
(46, 65, 22, 'nikhil.alumni26@quizcraft.test', 'SQL & Normalization Fundamentals (2024-25)', 5, 4, 20, 25, 80, 'PASS', 19, 'manual', 'Desktop', 'Chrome 133', '2025-02-21 15:30:00', 'manual', 0, 0.00, 1, 30, '2025-02-21 17:30:00', 1),
(47, 66, 22, 'bhumi.alumni26@quizcraft.test', 'SQL & Normalization Fundamentals (2024-25)', 5, 4, 20, 25, 80, 'PASS', 21, 'manual', 'Laptop', 'Edge 133', '2025-02-22 10:05:00', 'manual', 0, 0.00, 1, 30, '2025-02-22 12:05:00', 1),
(48, 59, 22, 'krishna.sem5@quizcraft.test', 'SQL & Normalization Fundamentals (2024-25)', 5, 5, 25, 25, 100, 'PASS', 15, 'manual', 'Desktop', 'Chrome 134', '2025-03-04 12:15:00', 'manual', 0, 0.00, 1, 30, '2025-03-04 14:15:00', 1),
(49, 36, 22, 'rohan.student@quizcraft.test', 'SQL & Normalization Fundamentals (2024-25)', 5, 3, 15, 25, 60, 'PASS', 22, 'timeout', 'Mobile', 'Chrome Mobile', '2025-03-05 16:40:00', 'time_expired', 1, 0.00, 1, 30, '2025-03-05 18:40:00', 1),
(50, 37, 21, 'meera.student@quizcraft.test', 'C Programming Basics (2024-25 Archive)', 5, 4, 20, 25, 80, 'PASS', 12, 'manual', 'Desktop', 'Chrome 134', '2025-04-11 10:30:00', 'manual', 0, 0.00, 1, 30, '2025-04-11 12:30:00', 1),
(51, 38, 22, 'kabir.student@quizcraft.test', 'SQL & Normalization Fundamentals (2024-25)', 5, 4, 20, 25, 80, 'PASS', 17, 'manual', 'Desktop', 'Chrome 135', '2025-05-09 11:00:00', 'manual', 0, 0.00, 1, 30, '2025-05-09 13:00:00', 1),
(52, 64, 27, 'krutika.alumni25@quizcraft.test', 'Surveying & Leveling Exam (2025-26)', 5, 4, 20, 25, 80, 'PASS', 19, 'manual', 'Desktop', 'Edge 136', '2025-06-03 10:20:00', 'manual', 0, 0.00, 1, 30, '2025-06-03 12:20:00', 1),
(53, 5, 21, 'harsh.joshi1911@gmail.com', 'C Programming Basics (2024-25 Archive)', 5, 4, 20, 25, 80, 'PASS', 10, 'manual', 'Desktop', 'Chrome 138', '2025-08-18 11:00:00', 'manual', 0, 0.00, 1, 30, '2025-08-18 13:00:00', 1),
(54, 7, 21, 'bibekchavda@gmail.com', 'C Programming Basics (2024-25 Archive)', 5, 4, 20, 25, 80, 'PASS', 14, 'manual', 'Laptop', 'Edge 138', '2025-08-19 10:10:00', 'manual', 0, 0.00, 1, 30, '2025-08-19 12:10:00', 1),
(55, 59, 24, 'krishna.sem5@quizcraft.test', 'Java OOP & Collections (2025-26)', 5, 5, 25, 25, 100, 'PASS', 16, 'manual', 'Desktop', 'Chrome 139', '2025-09-27 10:30:00', 'manual', 0, 0.00, 1, 30, '2025-09-27 12:30:00', 1),
(56, 60, 24, 'vivek.sem5@quizcraft.test', 'Java OOP & Collections (2025-26)', 5, 4, 20, 25, 80, 'PASS', 18, 'manual', 'Desktop', 'Firefox 140', '2025-09-28 14:00:00', 'manual', 0, 0.25, 1, 30, '2025-09-28 16:00:00', 1),
(57, 51, 24, 'snehal.sem2@quizcraft.test', 'Java OOP & Collections (2025-26)', 5, 4, 20, 25, 80, 'PASS', 20, 'manual', 'Laptop', 'Chrome 140', '2025-10-05 11:20:00', 'manual', 0, 0.25, 1, 30, '2025-10-05 13:20:00', 1),
(58, 56, 27, 'jaydeep.sem3@quizcraft.test', 'Surveying & Leveling Exam (2025-26)', 5, 4, 20, 25, 80, 'PASS', 18, 'manual', 'Mobile', 'Chrome Mobile', '2025-10-24 10:45:00', 'manual', 0, 0.00, 1, 30, '2025-10-24 12:45:00', 1),
(59, 67, 24, 'akash.detained@quizcraft.test', 'Java OOP & Collections (2025-26)', 5, 1, 4, 25, 16, 'FAIL', 24, 'timeout', 'Mobile', 'Chrome Mobile', '2025-10-28 16:30:00', 'time_expired', 2, 1.00, 1, 30, '2025-10-28 18:30:00', 1),
(60, 65, 25, 'nikhil.alumni26@quizcraft.test', 'Data Structures & Algorithms (2025-26)', 5, 5, 25, 25, 100, 'PASS', 21, 'manual', 'Desktop', 'Chrome 141', '2025-11-16 14:20:00', 'manual', 0, 0.00, 1, 30, '2025-11-16 16:20:00', 1),
(61, 59, 25, 'krishna.sem5@quizcraft.test', 'Data Structures & Algorithms (2025-26)', 5, 4, 20, 25, 80, 'PASS', 22, 'manual', 'Desktop', 'Chrome 141', '2025-11-17 15:10:00', 'manual', 0, 0.50, 1, 30, '2025-11-17 17:10:00', 1),
(62, 34, 25, 'aarav.student@quizcraft.test', 'Data Structures & Algorithms (2025-26)', 5, 4, 20, 25, 80, 'PASS', 23, 'manual', 'Laptop', 'Chrome 141', '2025-11-18 10:00:00', 'manual', 0, 0.50, 1, 30, '2025-11-18 12:00:00', 1),
(63, 35, 25, 'diya.student@quizcraft.test', 'Data Structures & Algorithms (2025-26)', 5, 3, 14, 25, 56, 'PASS', 25, 'manual', 'Laptop', 'Edge 141', '2025-11-19 11:30:00', 'manual', 1, 1.00, 1, 30, '2025-11-19 13:30:00', 1),
(64, 54, 28, 'siddharth.sem3@quizcraft.test', 'Web Technologies & REST APIs (2025-26)', 5, 5, 25, 25, 100, 'PASS', 14, 'manual', 'Desktop', 'Chrome 142', '2026-02-07 11:15:00', 'manual', 0, 0.00, 1, 30, '2026-02-07 13:15:00', 1),
(65, 61, 28, 'isha.sem5@quizcraft.test', 'Web Technologies & REST APIs (2025-26)', 5, 4, 20, 25, 80, 'PASS', 15, 'manual', 'Laptop', 'Chrome 142', '2026-02-08 14:30:00', 'manual', 0, 0.00, 1, 30, '2026-02-08 16:30:00', 1),
(66, 57, 28, 'priyanshi.sem4@quizcraft.test', 'Web Technologies & REST APIs (2025-26)', 5, 5, 25, 25, 100, 'PASS', 12, 'manual', 'Desktop', 'Chrome 142', '2026-02-09 09:40:00', 'manual', 0, 0.00, 1, 30, '2026-02-09 11:40:00', 1),
(67, 66, 28, 'bhumi.alumni26@quizcraft.test', 'Web Technologies & REST APIs (2025-26)', 5, 5, 25, 25, 100, 'PASS', 13, 'manual', 'Desktop', 'Edge 142', '2026-02-10 10:50:00', 'manual', 0, 0.00, 1, 30, '2026-02-10 12:50:00', 1),
(68, 65, 26, 'nikhil.alumni26@quizcraft.test', 'Operating Systems Mid-Sem (2025-26)', 5, 4, 20, 25, 80, 'PASS', 24, 'manual', 'Desktop', 'Chrome 143', '2026-03-12 10:15:00', 'manual', 0, 0.00, 1, 30, '2026-03-12 12:15:00', 1),
(69, 59, 26, 'krishna.sem5@quizcraft.test', 'Operating Systems Mid-Sem (2025-26)', 5, 5, 25, 25, 100, 'PASS', 20, 'manual', 'Desktop', 'Chrome 143', '2026-03-12 10:35:00', 'manual', 0, 0.00, 1, 30, '2026-03-12 12:35:00', 1),
(70, 60, 26, 'vivek.sem5@quizcraft.test', 'Operating Systems Mid-Sem (2025-26)', 5, 3, 15, 25, 60, 'PASS', 27, 'manual', 'Laptop', 'Firefox 143', '2026-03-13 11:05:00', 'manual', 1, 0.00, 1, 30, '2026-03-13 13:05:00', 1),
(71, 55, 29, 'mansi.sem3@quizcraft.test', 'Thermodynamics & Cycles (2025-26)', 5, 4, 20, 25, 80, 'PASS', 18, 'manual', 'Desktop', 'Chrome 143', '2026-03-21 10:20:00', 'manual', 0, 0.00, 1, 30, '2026-03-21 12:20:00', 1),
(72, 58, 29, 'omkar.sem4@quizcraft.test', 'Thermodynamics & Cycles (2025-26)', 5, 4, 20, 25, 80, 'PASS', 19, 'manual', 'Laptop', 'Edge 143', '2026-03-21 11:00:00', 'manual', 0, 0.00, 1, 30, '2026-03-21 13:00:00', 1),
(73, 62, 29, 'raghav.sem5@quizcraft.test', 'Thermodynamics & Cycles (2025-26)', 5, 5, 25, 25, 100, 'PASS', 16, 'manual', 'Desktop', 'Chrome 143', '2026-03-22 14:15:00', 'manual', 0, 0.00, 1, 30, '2026-03-22 16:15:00', 1),
(74, 68, 24, 'sagar.blocked@quizcraft.test', 'Java OOP & Collections (2025-26)', 5, 1, 4, 25, 16, 'FAIL', 15, 'auto', 'Desktop', 'Chrome 143', '2026-04-14 10:45:00', 'tab_limit', 3, 1.00, 1, 30, '2026-04-14 12:45:00', 1),
(75, 67, 25, 'akash.detained@quizcraft.test', 'Data Structures & Algorithms (2025-26)', 5, 1, 3, 25, 12, 'FAIL', 28, 'timeout', 'Mobile', 'Chrome Mobile', '2026-05-08 15:50:00', 'time_expired', 2, 2.00, 1, 30, '2026-05-08 17:50:00', 1),
(76, 66, 26, 'bhumi.alumni26@quizcraft.test', 'Operating Systems Mid-Sem (2025-26)', 5, 4, 20, 25, 80, 'PASS', 21, 'manual', 'Desktop', 'Edge 144', '2026-06-02 10:15:00', 'manual', 0, 0.00, 1, 30, '2026-06-02 12:15:00', 1),
(77, 47, 21, 'riya.sem1@quizcraft.test', 'C Programming Basics (2024-25 Archive)', 5, 4, 20, 25, 80, 'PASS', 11, 'manual', 'Laptop', 'Chrome 145', '2026-08-24 10:20:00', 'manual', 0, 0.00, 1, 30, '2026-08-24 12:20:00', 1),
(78, 48, 23, 'meet.sem1@quizcraft.test', 'Engineering Mechanics Final (2024-25)', 5, 3, 15, 25, 60, 'PASS', 21, 'manual', 'Mobile', 'Chrome Mobile', '2026-08-26 11:30:00', 'manual', 0, 0.00, 1, 30, '2026-08-26 13:30:00', 1),
(79, 49, 32, 'pooja.sem1@quizcraft.test', 'Cloud & DevOps Practice Pack (2026-27)', 5, 4, 20, 25, 80, 'PASS', 10, 'manual', 'Laptop', 'Chrome 145', '2026-09-18 14:10:00', 'manual', 0, 0.00, 1, 30, '2026-09-18 16:10:00', 1),
(80, 50, 33, 'yash.sem1@quizcraft.test', 'Manufacturing Processes Quiz (2026-27)', 5, 3, 15, 25, 60, 'PASS', 16, 'manual', 'Desktop', 'Edge 145', '2026-09-22 10:40:00', 'manual', 0, 0.00, 1, 30, '2026-09-22 12:40:00', 1),
(81, 59, 30, 'krishna.sem5@quizcraft.test', 'PHP 8 & MySQLi Proctored Exam (2026-27)', 5, 5, 25, 25, 100, 'PASS', 19, 'manual', 'Desktop', 'Chrome 146', '2026-11-08 10:25:00', 'manual', 0, 0.00, 1, 30, '2026-11-08 12:25:00', 1),
(82, 60, 30, 'vivek.sem5@quizcraft.test', 'PHP 8 & MySQLi Proctored Exam (2026-27)', 5, 4, 20, 25, 80, 'PASS', 24, 'manual', 'Desktop', 'Firefox 146', '2026-11-09 11:00:00', 'manual', 1, 0.25, 1, 30, '2026-11-09 13:00:00', 1),
(83, 5, 30, 'harsh.joshi1911@gmail.com', 'PHP 8 & MySQLi Proctored Exam (2026-27)', 5, 4, 20, 25, 80, 'PASS', 21, 'manual', 'Desktop', 'Chrome 146', '2026-11-10 15:15:00', 'manual', 0, 0.25, 1, 30, '2026-11-10 17:15:00', 1),
(84, 7, 30, 'bibekchavda@gmail.com', 'PHP 8 & MySQLi Proctored Exam (2026-27)', 5, 3, 15, 25, 60, 'PASS', 27, 'auto', 'Laptop', 'Edge 146', '2026-11-11 10:50:00', 'tab_limit', 2, 0.50, 1, 30, '2026-11-11 12:50:00', 1),
(85, 59, 31, 'krishna.sem5@quizcraft.test', 'Computer Networks Mastery (2026-27)', 5, 5, 25, 25, 100, 'PASS', 17, 'manual', 'Desktop', 'Chrome 146', '2026-12-03 09:40:00', 'manual', 0, 0.00, 1, 30, '2026-12-03 11:40:00', 1),
(86, 60, 31, 'vivek.sem5@quizcraft.test', 'Computer Networks Mastery (2026-27)', 5, 4, 20, 25, 80, 'PASS', 19, 'manual', 'Laptop', 'Chrome 146', '2026-12-04 14:20:00', 'manual', 0, 0.00, 1, 30, '2026-12-04 16:20:00', 1),
(87, 61, 32, 'isha.sem5@quizcraft.test', 'Cloud & DevOps Practice Pack (2026-27)', 5, 5, 25, 25, 100, 'PASS', 9, 'manual', 'Laptop', 'Chrome 146', '2026-12-12 10:15:00', 'manual', 0, 0.00, 1, 30, '2026-12-12 12:15:00', 1),
(88, 53, 32, 'tanvi.sem2@quizcraft.test', 'Cloud & DevOps Practice Pack (2026-27)', 5, 4, 20, 25, 80, 'PASS', 11, 'manual', 'Desktop', 'Edge 146', '2026-12-15 16:05:00', 'manual', 0, 0.00, 1, 30, '2026-12-15 18:05:00', 1),
(89, 62, 33, 'raghav.sem5@quizcraft.test', 'Manufacturing Processes Quiz (2026-27)', 5, 4, 20, 25, 80, 'PASS', 14, 'manual', 'Desktop', 'Chrome 146', '2026-12-16 11:25:00', 'manual', 0, 0.00, 1, 30, '2026-12-16 13:25:00', 1),
(90, 57, 31, 'priyanshi.sem4@quizcraft.test', 'Computer Networks Mastery (2026-27)', 5, 4, 20, 25, 80, 'PASS', 18, 'manual', 'Desktop', 'Chrome 146', '2026-12-20 12:10:00', 'manual', 0, 0.00, 1, 30, '2026-12-20 14:10:00', 1),
(91, 58, 33, 'omkar.sem4@quizcraft.test', 'Manufacturing Processes Quiz (2026-27)', 5, 4, 20, 25, 80, 'PASS', 15, 'manual', 'Laptop', 'Edge 146', '2026-12-22 15:40:00', 'manual', 0, 0.00, 1, 30, '2026-12-22 17:40:00', 1);

-- --------------------------------------------------------

--
-- Table structure for table `result_reviews`
--

CREATE TABLE `result_reviews` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `result_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `reason` text NOT NULL,
  `state` enum('requested','proposed','approved','rejected') NOT NULL DEFAULT 'requested',
  `proposed_by` int(11) DEFAULT NULL,
  `decided_by` int(11) DEFAULT NULL,
  `proposed_score` int(11) DEFAULT NULL,
  `before_json` text DEFAULT NULL,
  `after_json` text DEFAULT NULL,
  `decision_note` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `result_reviews`
--

INSERT INTO `result_reviews` (`id`, `result_id`, `user_id`, `reason`, `state`, `proposed_by`, `decided_by`, `proposed_score`, `before_json`, `after_json`, `decision_note`, `created_at`, `updated_at`) VALUES
(1, 40, 63, 'Requesting manual check on Q3 wording regarding SQL normalization.', 'requested', NULL, NULL, NULL, '{\"score\":25,\"total_marks\":25}', NULL, NULL, '2026-12-22 10:15:00', '2026-12-22 10:15:00'),
(2, 41, 64, 'Network lagged briefly before final submission; please review Q4.', 'requested', NULL, NULL, NULL, '{\"score\":20,\"total_marks\":25}', NULL, NULL, '2026-12-25 14:20:00', '2026-12-25 14:20:00'),
(3, 42, 65, 'Verified partial ambiguity in option B; proposing +5 marks.', 'proposed', 31, NULL, 20, '{\"score\":20,\"total_marks\":25}', '{\"score\":20,\"total_marks\":25}', NULL, '2026-12-19 11:00:00', '2026-12-19 11:00:00'),
(4, 43, 59, 'Re-evaluated PHP code snippet explanation; student answer is accurate.', 'proposed', 30, NULL, 25, '{\"score\":25,\"total_marks\":25}', '{\"score\":25,\"total_marks\":25}', NULL, '2026-12-23 16:30:00', '2026-12-23 16:30:00'),
(5, 44, 60, 'Teacher verified answer key mismatch on Q2.', 'approved', 31, 1, 25, '{\"score\":20,\"total_marks\":25}', '{\"score\":25,\"total_marks\":25}', 'Approved by Super Admin; score updated.', '2025-11-28 09:45:00', '2025-11-28 09:45:00'),
(6, 45, 63, 'Auto-submitted due to power flicker; grace credit approved.', 'approved', 30, 1, 20, '{\"score\":25,\"total_marks\":25}', '{\"score\":20,\"total_marks\":25}', 'Verified UPS outage log with lab.', '2026-03-25 13:10:00', '2026-03-25 13:10:00'),
(7, 46, 65, 'Confirmed contour diagram interpretation.', 'approved', 33, 2, 20, '{\"score\":20,\"total_marks\":25}', '{\"score\":20,\"total_marks\":25}', 'Approved after dept review.', '2026-10-18 15:00:00', '2026-10-18 15:00:00'),
(8, 47, 66, 'Requested extra marks for unanswered Q5.', 'rejected', 32, 1, 10, '{\"score\":20,\"total_marks\":25}', '{\"score\":10,\"total_marks\":25}', 'Declined: question remained blank at timeout.', '2026-05-12 17:00:00', '2026-05-12 17:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_system_role` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `description`, `is_system_role`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Super Admin', 'Full system access across all colleges and departments.', 1, 'active', '2026-08-11 13:07:10', '2026-08-22 12:19:08'),
(2, 'Teacher', 'Creates quizzes and manages student results.', 1, 'active', '2026-08-11 13:07:10', '2026-08-11 13:07:10'),
(3, 'Student', 'Attempts quizzes and views own results.', 1, 'active', '2026-08-11 13:07:10', '2026-08-11 13:07:10');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `role_id` int(11) NOT NULL,
  `permission_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_permissions`
--

INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4),
(1, 5),
(1, 6),
(1, 7),
(1, 8),
(1, 9),
(1, 10),
(1, 11),
(1, 12),
(1, 13),
(1, 14),
(1, 15),
(1, 16),
(1, 17),
(1, 18),
(1, 19),
(1, 20),
(1, 21),
(1, 22),
(1, 23),
(1, 24),
(1, 25),
(1, 26),
(1, 27),
(1, 28),
(1, 29),
(1, 30),
(1, 31),
(1, 32),
(2, 1),
(2, 3),
(2, 4),
(2, 5),
(2, 6),
(2, 9),
(2, 11),
(2, 12),
(2, 16),
(2, 17),
(2, 18),
(2, 19),
(2, 20),
(2, 22),
(2, 23),
(2, 24),
(2, 26),
(2, 27),
(2, 28),
(2, 29),
(2, 30),
(2, 32),
(3, 14),
(3, 15),
(3, 27);

-- --------------------------------------------------------

--
-- Table structure for table `security_audit`
--

CREATE TABLE `security_audit` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `payload` text NOT NULL,
  `previous_hash` char(64) NOT NULL,
  `entry_hash` char(64) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `security_audit`
--

INSERT INTO `security_audit` (`id`, `payload`, `previous_hash`, `entry_hash`, `created_at`) VALUES
(1, '{\"actor\":1,\"action\":\"session_archive\",\"data\":{\"session\":\"2024-25\",\"pdf\":\"academic-archives\\/session_2024_25.pdf\"},\"at\":\"2026-12-27T10:29:08+00:00\",\"nonce\":\"010c1e06421af570\"}', '0000000000000000000000000000000000000000000000000000000000000000', '18ba31a5487530df32a3bd748fa5065110fd1af53bcc5ccbe082d7d4cb38c2d0', '2025-06-30 23:55:00'),
(2, '{\"actor\":1,\"action\":\"graduation_batch\",\"data\":{\"session\":\"2024-25\",\"graduated\":[63,64]},\"at\":\"2026-12-27T10:29:08+00:00\",\"nonce\":\"a91154acb0731329\"}', '18ba31a5487530df32a3bd748fa5065110fd1af53bcc5ccbe082d7d4cb38c2d0', 'ebb970b697e4f4dd1021fb5e7c38579a98cf7fb78ebd182b48a109f10966cceb', '2025-06-30 23:56:00'),
(3, '{\"actor\":30,\"action\":\"tournament_close\",\"data\":{\"tournament_id\":5,\"winner\":65},\"at\":\"2026-12-27T10:29:08+00:00\",\"nonce\":\"b7177dfe81472695\"}', 'ebb970b697e4f4dd1021fb5e7c38579a98cf7fb78ebd182b48a109f10966cceb', '34e41664c669fdf7caa395a0007eea73df62f0361de809aa9104231719185107', '2025-09-12 12:00:00'),
(4, '{\"actor\":1,\"action\":\"session_archive\",\"data\":{\"session\":\"2025-26\",\"pdf\":\"academic-archives\\/session_2025_26.pdf\"},\"at\":\"2026-12-27T10:29:08+00:00\",\"nonce\":\"021be25080a9ed4d\"}', '34e41664c669fdf7caa395a0007eea73df62f0361de809aa9104231719185107', '93d7f58831eab8688f582fbcd3ff7e5cf7e5309a4bcab167b34dddd1c2dde122', '2026-06-30 23:55:00'),
(5, '{\"actor\":1,\"action\":\"graduation_batch\",\"data\":{\"session\":\"2025-26\",\"graduated\":[65,66]},\"at\":\"2026-12-27T10:29:08+00:00\",\"nonce\":\"7bd7976cf0b2caaf\"}', '93d7f58831eab8688f582fbcd3ff7e5cf7e5309a4bcab167b34dddd1c2dde122', '62b11fdc2e79dd913357d582a7392172234f9fc57d9130661e63fd58046c1181', '2026-06-30 23:57:00'),
(6, '{\"actor\":1,\"action\":\"promotion_rules_set\",\"data\":{\"min_pass_percentage\":40,\"auto\":true},\"at\":\"2026-12-27T10:29:08+00:00\",\"nonce\":\"60185b615cffe849\"}', '62b11fdc2e79dd913357d582a7392172234f9fc57d9130661e63fd58046c1181', 'f93d1b477c31d80b93c73cc32a064093f062ff667209fa8da77893d00c3b0dba', '2026-07-01 09:05:00'),
(7, '{\"actor\":1,\"action\":\"student_quiz_blocked\",\"data\":{\"student_id\":68,\"reason\":\"repeated_proctor_violation\"},\"at\":\"2026-12-27T10:29:08+00:00\",\"nonce\":\"6cf5d9c134609457\"}', 'f93d1b477c31d80b93c73cc32a064093f062ff667209fa8da77893d00c3b0dba', '1185e77d1c27b5a9c7c32da548f2a83526a12bf7a4d518d44b781c8a548f113c', '2026-12-21 10:15:00'),
(8, '{\"actor\":1,\"action\":\"future_session_draft\",\"data\":{\"session\":\"2027-28\",\"status\":\"upcoming\"},\"at\":\"2026-12-27T10:29:08+00:00\",\"nonce\":\"be288363a80acf65\"}', '1185e77d1c27b5a9c7c32da548f2a83526a12bf7a4d518d44b781c8a548f113c', 'b5b4e12200f6cf71e4c137969d9ca7c8c86daa074a00032d98f9b4a2cb76aacc', '2026-12-27 10:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `security_events`
--

CREATE TABLE `security_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `event_type` varchar(80) NOT NULL,
  `severity` enum('info','warning','critical') NOT NULL DEFAULT 'info',
  `details` varchar(1000) NOT NULL,
  `state` enum('open','reviewed') NOT NULL DEFAULT 'open',
  `reviewed_by` int(11) DEFAULT NULL,
  `review_note` varchar(1000) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `security_events`
--

INSERT INTO `security_events` (`id`, `user_id`, `event_type`, `severity`, `details`, `state`, `reviewed_by`, `review_note`, `created_at`) VALUES
(1, 1, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-09-12 15:19:48'),
(2, 2, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-09-12 15:34:56'),
(3, 3, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-09-12 15:59:58'),
(4, 1, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-09-13 10:13:48'),
(5, 2, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-09-13 10:18:48'),
(6, 1, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-10-08 22:06:00'),
(7, 2, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-10-08 22:13:03'),
(8, 4, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-10-08 22:15:50'),
(9, 5, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-10-08 22:20:41'),
(10, 7, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-10-09 11:47:40'),
(11, 2, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-10-11 16:58:34'),
(12, 2, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-10-29 13:05:15'),
(13, 2, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-10-29 18:32:08'),
(14, 7, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-10-29 18:35:27'),
(15, 1, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-10-29 19:55:30'),
(16, 7, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-10-30 13:20:06'),
(17, 5, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-10-30 13:25:11'),
(18, 11, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-10-30 13:31:06'),
(19, 3, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-10-30 15:53:27'),
(20, 5, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-10-30 16:02:05'),
(21, 5, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-11-04 21:43:38'),
(22, 2, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-11-04 21:51:57'),
(23, 12, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-11-04 23:47:03'),
(24, 1, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-11-04 23:50:36'),
(25, 1, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-10 15:25:00'),
(26, 13, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-10 15:37:12'),
(27, 7, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-10 15:41:50'),
(28, 15, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-10 19:19:40'),
(29, 7, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-10 19:21:40'),
(30, 15, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-11 18:10:20'),
(31, 5, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-12 11:35:28'),
(32, 15, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-12 11:44:52'),
(33, 1, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-14 17:31:33'),
(34, 1, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-14 18:14:50'),
(35, 3, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-14 18:15:38'),
(36, 1, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-25 14:13:18'),
(37, 3, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-25 14:26:24'),
(38, 42, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-25 14:39:48'),
(39, 3, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-27 13:20:39'),
(40, 34, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-27 13:44:10'),
(41, 68, 'exam_violation', 'critical', 'Repeated tab switching (3x) and webcam motion warnings during Mid-Sem.', 'open', NULL, NULL, '2026-12-21 10:12:00'),
(42, 67, 'exam_violation', 'warning', 'Timeout submission after 2 tab switches in DSA exam.', 'reviewed', 30, NULL, '2026-05-08 15:52:00'),
(43, 1, 'data_export', 'info', 'Exported archived 2025-26 academic session report PDF.', 'reviewed', 1, NULL, '2026-06-30 23:55:00'),
(44, 1, 'data_export', 'info', 'Generated graduation transcript PDF for Batch 2026 alumni.', 'reviewed', 1, NULL, '2026-06-28 11:15:00'),
(45, 44, 'policy_update', 'info', 'Updated mandatory webcam & screen-share proctoring policy.', 'reviewed', 1, NULL, '2026-11-01 09:05:00'),
(46, 30, 'login_success', 'info', 'Faculty login verified from campus workstation.', 'reviewed', 30, NULL, '2026-12-27 08:55:00'),
(47, 1, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-27 19:35:30'),
(48, 1, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-27 21:06:20'),
(49, 1, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-27 21:07:24'),
(50, 3, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-27 21:08:29'),
(51, 5, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-27 21:09:21'),
(52, 1, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-27 21:18:15'),
(53, 1, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-28 09:59:51'),
(54, 5, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-28 10:08:08'),
(55, 37, 'new_browser', 'warning', 'A previously unseen browser label signed in. This is a signal, not proof of compromise.', 'open', NULL, NULL, '2026-12-28 10:12:31');

-- --------------------------------------------------------

--
-- Table structure for table `semesters`
--

CREATE TABLE `semesters` (
  `id` int(11) NOT NULL,
  `college_id` int(11) DEFAULT NULL,
  `course_id` int(11) DEFAULT NULL,
  `session_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `number` int(11) NOT NULL DEFAULT 1,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `manual_status` enum('auto','active','inactive','archived') NOT NULL DEFAULT 'auto',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `semesters`
--

INSERT INTO `semesters` (`id`, `college_id`, `course_id`, `session_id`, `name`, `number`, `start_date`, `end_date`, `is_current`, `status`, `manual_status`, `created_at`, `updated_at`) VALUES
(1, NULL, NULL, 1, 'Semester 1', 1, '2026-07-01', '2026-12-30', 1, 'active', 'auto', '2026-12-11 17:59:58', '2026-12-27 10:00:00'),
(2, NULL, NULL, 1, 'Semester 2', 2, '2027-01-01', '2027-06-30', 0, 'inactive', 'auto', '2026-12-11 17:59:58', '2026-12-27 10:00:00'),
(3, NULL, NULL, 1, 'Semester 3', 3, '2026-07-01', '2026-12-30', 0, 'active', 'auto', '2026-12-11 17:59:58', '2026-12-27 10:00:00'),
(4, NULL, NULL, 1, 'Semester 4', 4, '2027-01-01', '2027-06-30', 0, 'inactive', 'auto', '2026-12-11 17:59:58', '2026-12-27 10:00:00'),
(5, NULL, NULL, 1, 'Semester 5', 5, '2026-07-01', '2026-12-30', 0, 'active', 'auto', '2026-12-11 17:59:58', '2026-12-27 10:00:00'),
(6, NULL, NULL, 1, 'Semester 6', 6, '2027-01-01', '2027-06-30', 0, 'inactive', 'auto', '2026-12-11 17:59:58', '2026-12-27 10:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `semester_progression_history`
--

CREATE TABLE `semester_progression_history` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `from_session_id` int(11) DEFAULT NULL,
  `to_session_id` int(11) DEFAULT NULL,
  `from_semester_id` int(11) DEFAULT NULL,
  `to_semester_id` int(11) DEFAULT NULL,
  `from_status` varchar(40) NOT NULL,
  `to_status` varchar(40) NOT NULL,
  `promotion_type` enum('automatic','manual','detention','re_promotion','graduation','reversal') NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `changed_by` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `is_reversed` tinyint(1) NOT NULL DEFAULT 0,
  `reversed_by` int(11) DEFAULT NULL,
  `reversed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `semester_progression_history`
--

INSERT INTO `semester_progression_history` (`id`, `student_id`, `from_session_id`, `to_session_id`, `from_semester_id`, `to_semester_id`, `from_status`, `to_status`, `promotion_type`, `reason`, `changed_by`, `approved_by`, `is_reversed`, `reversed_by`, `reversed_at`, `created_at`) VALUES
(1, 38, 1, 1, 4, 5, 'active', 'promoted', 'automatic', 'Promoted to Semester 5 after passing Sem 4', 1, 1, 0, NULL, NULL, '2026-12-11 18:22:19'),
(2, 36, 1, 1, 2, 3, 'active', 'promoted', 'manual', 'Promoted to Semester 3', 31, 1, 0, NULL, NULL, '2026-12-11 18:22:19'),
(3, 34, 1, 1, 1, 2, 'active', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-12 10:47:40'),
(4, 35, 1, 1, 1, 2, 'active', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-12 10:47:40'),
(5, 41, 1, 1, 1, 2, 'active', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-12 10:47:40'),
(6, 36, 1, 1, 3, 4, 'active', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-12 10:47:40'),
(7, 37, 1, 1, 3, 4, 'active', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-12 10:47:40'),
(8, 42, 1, 1, 3, 4, 'active', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-12 10:47:40'),
(9, 38, 1, 1, 5, 6, 'active', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-12 10:47:40'),
(10, 39, 1, 1, 5, 6, 'active', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-12 10:47:40'),
(11, 40, 1, 1, 5, 6, 'active', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-12 10:47:40'),
(12, 43, 1, 1, 5, 6, 'active', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-12 10:47:40'),
(13, 34, 1, 1, 2, 3, 'promoted', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-12 10:49:56'),
(14, 35, 1, 1, 2, 3, 'promoted', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-12 10:49:56'),
(15, 41, 1, 1, 2, 3, 'promoted', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-12 10:49:56'),
(16, 36, 1, 1, 4, 5, 'promoted', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-12 10:49:56'),
(17, 37, 1, 1, 4, 5, 'promoted', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-12 10:49:56'),
(18, 42, 1, 1, 4, 5, 'promoted', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-12 10:49:56'),
(19, 38, 1, 1, 6, NULL, 'promoted', 'graduation_completed', 'graduation', 'Automatic graduation on final semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-12 10:49:56'),
(20, 39, 1, 1, 6, NULL, 'promoted', 'graduation_completed', 'graduation', 'Automatic graduation on final semester completion', NULL, NULL, 1, 1, '2026-12-26 11:11:18', '2026-12-12 10:49:56'),
(21, 40, 1, 1, 6, NULL, 'promoted', 'graduation_completed', 'graduation', 'Automatic graduation on final semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-12 10:49:56'),
(22, 43, 1, 1, 6, NULL, 'promoted', 'graduation_completed', 'graduation', 'Automatic graduation on final semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-12 10:49:56'),
(23, 39, 1, 1, 6, 6, 'graduation_completed', 'promoted', 'reversal', 'Restored from Pass-Out / Alumni list by Admin', 1, 1, 0, NULL, NULL, '2026-12-26 11:11:18'),
(24, 5, 1, 1, 1, 2, 'active', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-26 11:12:28'),
(25, 7, 1, 1, 1, 2, 'active', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-26 11:12:28'),
(26, 42, 1, 1, 1, 2, 'promoted', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-26 11:12:28'),
(27, 5, 1, 1, 3, 4, 'promoted', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-26 11:14:26'),
(28, 7, 1, 1, 3, 4, 'promoted', 'promoted', 'automatic', 'Automatic promotion on semester completion', NULL, NULL, 0, NULL, NULL, '2026-12-26 11:14:26'),
(29, 63, 4, 4, 1, 2, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 1 -> Sem 2.', 1, 1, 0, NULL, NULL, '2025-01-01 10:00:00'),
(30, 63, 4, 4, 2, 3, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 2 -> Sem 3.', 1, 1, 0, NULL, NULL, '2025-07-01 10:00:00'),
(31, 63, 4, 4, 3, 4, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 3 -> Sem 4.', 1, 1, 0, NULL, NULL, '2026-01-01 10:00:00'),
(32, 63, 4, 4, 4, 5, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 4 -> Sem 5.', 1, 1, 0, NULL, NULL, '2026-07-01 10:00:00'),
(33, 63, 4, 4, 5, 6, 'active', 'graduation_completed', 'graduation', 'Completed all 6 diploma semesters with >=40% average.', 1, 1, 0, NULL, NULL, '2027-01-01 10:00:00'),
(34, 64, 4, 4, 1, 2, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 1 -> Sem 2.', 1, 1, 0, NULL, NULL, '2025-01-01 10:00:00'),
(35, 64, 4, 4, 2, 3, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 2 -> Sem 3.', 1, 1, 0, NULL, NULL, '2025-07-01 10:00:00'),
(36, 64, 4, 4, 3, 4, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 3 -> Sem 4.', 1, 1, 0, NULL, NULL, '2026-01-01 10:00:00'),
(37, 64, 4, 4, 4, 5, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 4 -> Sem 5.', 1, 1, 0, NULL, NULL, '2026-07-01 10:00:00'),
(38, 64, 4, 4, 5, 6, 'active', 'graduation_completed', 'graduation', 'Completed all 6 diploma semesters with >=40% average.', 1, 1, 0, NULL, NULL, '2027-01-01 10:00:00'),
(39, 65, 3, 3, 1, 2, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 1 -> Sem 2.', 1, 1, 0, NULL, NULL, '2025-01-05 10:00:00'),
(40, 65, 3, 3, 2, 3, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 2 -> Sem 3.', 1, 1, 0, NULL, NULL, '2025-07-05 10:00:00'),
(41, 65, 3, 3, 3, 4, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 3 -> Sem 4.', 1, 1, 0, NULL, NULL, '2026-01-05 10:00:00'),
(42, 65, 3, 3, 4, 5, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 4 -> Sem 5.', 1, 1, 0, NULL, NULL, '2026-07-05 10:00:00'),
(43, 65, 3, 3, 5, 6, 'active', 'graduation_completed', 'graduation', 'Completed all 6 diploma semesters with >=40% average.', 1, 1, 0, NULL, NULL, '2027-01-05 10:00:00'),
(44, 66, 3, 3, 1, 2, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 1 -> Sem 2.', 1, 1, 0, NULL, NULL, '2025-01-05 10:00:00'),
(45, 66, 3, 3, 2, 3, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 2 -> Sem 3.', 1, 1, 0, NULL, NULL, '2025-07-05 10:00:00'),
(46, 66, 3, 3, 3, 4, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 3 -> Sem 4.', 1, 1, 0, NULL, NULL, '2026-01-05 10:00:00'),
(47, 66, 3, 3, 4, 5, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 4 -> Sem 5.', 1, 1, 0, NULL, NULL, '2026-07-05 10:00:00'),
(48, 66, 3, 3, 5, 6, 'active', 'graduation_completed', 'graduation', 'Completed all 6 diploma semesters with >=40% average.', 1, 1, 0, NULL, NULL, '2027-01-05 10:00:00'),
(49, 59, 1, 1, 1, 2, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 1 -> Sem 2.', 1, 1, 0, NULL, NULL, '2025-01-08 10:00:00'),
(50, 59, 1, 1, 2, 3, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 2 -> Sem 3.', 1, 1, 0, NULL, NULL, '2025-07-08 10:00:00'),
(51, 59, 1, 1, 3, 4, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 3 -> Sem 4.', 1, 1, 0, NULL, NULL, '2026-01-08 10:00:00'),
(52, 59, 1, 1, 4, 5, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 4 -> Sem 5.', 1, 1, 0, NULL, NULL, '2026-07-08 10:00:00'),
(53, 60, 1, 1, 1, 2, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 1 -> Sem 2.', 1, 1, 0, NULL, NULL, '2025-01-08 10:00:00'),
(54, 60, 1, 1, 2, 3, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 2 -> Sem 3.', 1, 1, 0, NULL, NULL, '2025-07-08 10:00:00'),
(55, 60, 1, 1, 3, 4, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 3 -> Sem 4.', 1, 1, 0, NULL, NULL, '2026-01-08 10:00:00'),
(56, 60, 1, 1, 4, 5, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 4 -> Sem 5.', 1, 1, 0, NULL, NULL, '2026-07-08 10:00:00'),
(57, 61, 1, 1, 1, 2, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 1 -> Sem 2.', 1, 1, 0, NULL, NULL, '2025-01-09 10:00:00'),
(58, 61, 1, 1, 2, 3, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 2 -> Sem 3.', 1, 1, 0, NULL, NULL, '2025-07-09 10:00:00'),
(59, 61, 1, 1, 3, 4, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 3 -> Sem 4.', 1, 1, 0, NULL, NULL, '2026-01-09 10:00:00'),
(60, 61, 1, 1, 4, 5, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 4 -> Sem 5.', 1, 1, 0, NULL, NULL, '2026-07-09 10:00:00'),
(61, 62, 1, 1, 1, 2, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 1 -> Sem 2.', 1, 1, 0, NULL, NULL, '2025-01-09 10:00:00'),
(62, 62, 1, 1, 2, 3, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 2 -> Sem 3.', 1, 1, 0, NULL, NULL, '2025-07-09 10:00:00'),
(63, 62, 1, 1, 3, 4, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 3 -> Sem 4.', 1, 1, 0, NULL, NULL, '2026-01-09 10:00:00'),
(64, 62, 1, 1, 4, 5, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 4 -> Sem 5.', 1, 1, 0, NULL, NULL, '2026-07-09 10:00:00'),
(65, 57, 1, 1, 1, 2, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 1 -> Sem 2.', 1, 1, 0, NULL, NULL, '2025-07-12 10:00:00'),
(66, 57, 1, 1, 2, 3, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 2 -> Sem 3.', 1, 1, 0, NULL, NULL, '2026-01-12 10:00:00'),
(67, 57, 1, 1, 3, 4, 'active', 'eligible_for_promotion', 'automatic', 'Auto-promoted Sem 3 -> Sem 4.', 1, 1, 0, NULL, NULL, '2026-07-12 10:00:00'),
(68, 58, 1, 1, 1, 2, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 1 -> Sem 2.', 1, 1, 0, NULL, NULL, '2025-07-12 10:00:00'),
(69, 58, 1, 1, 2, 3, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 2 -> Sem 3.', 1, 1, 0, NULL, NULL, '2026-01-12 10:00:00'),
(70, 58, 1, 1, 3, 4, 'active', 'eligible_for_promotion', 'automatic', 'Auto-promoted Sem 3 -> Sem 4.', 1, 1, 0, NULL, NULL, '2026-07-12 10:00:00'),
(71, 54, 1, 1, 1, 2, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 1 -> Sem 2.', 1, 1, 0, NULL, NULL, '2026-01-08 10:00:00'),
(72, 54, 1, 1, 2, 3, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 2 -> Sem 3.', 1, 1, 0, NULL, NULL, '2026-07-08 10:00:00'),
(73, 55, 1, 1, 1, 2, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 1 -> Sem 2.', 1, 1, 0, NULL, NULL, '2026-01-08 10:00:00'),
(74, 55, 1, 1, 2, 3, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 2 -> Sem 3.', 1, 1, 0, NULL, NULL, '2026-07-08 10:00:00'),
(75, 56, 1, 1, 1, 2, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 1 -> Sem 2.', 1, 1, 0, NULL, NULL, '2026-01-09 10:00:00'),
(76, 56, 1, 1, 2, 3, 'active', 'active', 'automatic', 'Auto-promoted Sem 2 -> Sem 3.', 1, 1, 0, NULL, NULL, '2026-07-09 10:00:00'),
(77, 51, 1, 1, 1, 2, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 1 -> Sem 2.', 1, 1, 0, NULL, NULL, '2026-07-08 10:00:00'),
(78, 52, 1, 1, 1, 2, 'active', 'active', 'automatic', 'Auto-promoted Sem 1 -> Sem 2.', 1, 1, 0, NULL, NULL, '2026-07-08 10:00:00'),
(79, 53, 1, 1, 1, 2, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 1 -> Sem 2.', 1, 1, 0, NULL, NULL, '2026-07-09 10:00:00'),
(80, 67, 1, 1, 1, 2, 'active', 'promoted', 'automatic', 'Auto-promoted Sem 1 -> Sem 2.', 1, 1, 0, NULL, NULL, '2025-07-15 10:00:00'),
(81, 67, 1, 1, 2, 3, 'active', 'detained', 'detention', 'Below minimum pass percentage and attendance.', 1, 1, 0, NULL, NULL, '2026-01-15 10:00:00'),
(82, 68, 1, 1, 1, 2, 'active', 'repeating', 'automatic', 'Auto-promoted Sem 1 -> Sem 2.', 1, 1, 0, NULL, NULL, '2026-01-12 10:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `semester_transfer_history`
--

CREATE TABLE `semester_transfer_history` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `from_session_id` int(11) DEFAULT NULL,
  `to_session_id` int(11) DEFAULT NULL,
  `from_semester_id` int(11) DEFAULT NULL,
  `to_semester_id` int(11) NOT NULL,
  `transferred_by` int(11) DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `transferred_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `semester_transfer_history`
--

INSERT INTO `semester_transfer_history` (`id`, `student_id`, `from_session_id`, `to_session_id`, `from_semester_id`, `to_semester_id`, `transferred_by`, `reason`, `transferred_at`) VALUES
(1, 36, 1, 1, 5, 6, 1, 'New Academic Year 2027-28 (Sem 5 -> Sem 6)', '2026-12-26 11:13:22'),
(2, 37, 1, 1, 5, 6, 1, 'New Academic Year 2027-28 (Sem 5 -> Sem 6)', '2026-12-26 11:13:22'),
(3, 34, 1, 1, 3, 4, 1, 'New Academic Year 2027-28 (Sem 3 -> Sem 4)', '2026-12-26 11:13:22'),
(4, 35, 1, 1, 3, 4, 1, 'New Academic Year 2027-28 (Sem 3 -> Sem 4)', '2026-12-26 11:13:22'),
(5, 5, 1, 1, 2, 3, 1, 'New Academic Year 2027-28 (Sem 2 -> Sem 3)', '2026-12-26 11:13:22'),
(6, 7, 1, 1, 2, 3, 1, 'New Academic Year 2027-28 (Sem 2 -> Sem 3)', '2026-12-26 11:13:22'),
(7, 42, 1, 1, 2, 3, 1, 'New Academic Year 2027-28 (Sem 2 -> Sem 3)', '2026-12-26 11:13:22'),
(8, 41, 1, 1, 1, 2, 1, 'New Academic Year 2027-28 (Sem 1 -> Sem 2)', '2026-12-26 11:13:22'),
(9, 47, 1, 1, 1, 1, 1, 'Section balancing for Computer Sem 1', '2026-07-15 11:00:00'),
(10, 54, 1, 1, 1, 3, 1, 'Transferred from provisional intake batch', '2026-07-15 11:00:00'),
(11, 57, 1, 1, 3, 4, 1, 'Mid-session fast-track promotion verified', '2026-07-15 11:00:00'),
(12, 61, 1, 1, 4, 5, 1, 'Completed Sem 4 lab credits early', '2026-07-15 11:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `shop_items`
--

CREATE TABLE `shop_items` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `cost` int(11) NOT NULL DEFAULT 100,
  `item_type` varchar(50) NOT NULL DEFAULT 'avatar',
  `item_value` varchar(255) NOT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `college_id` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `rarity` enum('common','rare','epic','legendary') NOT NULL DEFAULT 'common',
  `is_ai` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `shop_items`
--

INSERT INTO `shop_items` (`id`, `name`, `description`, `cost`, `item_type`, `item_value`, `icon`, `college_id`, `department_id`, `created_by`, `rarity`, `is_ai`, `status`, `created_at`) VALUES
(1, 'Emerald Code Exterminator', 'Elite badge for algorithm masters in Civil Engineering', 250, 'badge', 'emerald', 'bi-code-slash', 1, 2, 5, 'legendary', 1, 'active', '2026-10-30 15:10:02'),
(2, 'Cyber Bot Companion', '', 100, 'avatar', 'https://api.dicebear.com/7.x/bottts/svg?seed=CyberBot', 'bi-person-circle', 1, NULL, 2, 'rare', 0, 'active', '2026-10-30 15:18:18'),
(3, 'Neural Cyborg Avatar', 'A sleek cybernetic android avatar pulsing with neural circuitry, perfect for AI fans.', 250, 'avatar', 'https://avatars.dicebear.com/api/bottts/neural-cyber-cyborg.svg?skinColor=light&eyes=laser&mouth=smile', 'bi-robot', NULL, 2, 2, 'epic', 1, 'active', '2026-10-30 15:18:38'),
(4, 'Notionist Thinker', '', 100, 'avatar', 'https://api.dicebear.com/7.x/notionists/svg?seed=ThinkerNotion', 'bi-person-circle', NULL, NULL, 2, 'rare', 0, 'active', '2026-10-30 15:18:56'),
(5, 'Cyber Purple Frame', '', 100, 'frame', 'frame-cyber-purple', 'bi-circle-square', NULL, NULL, 2, 'rare', 0, 'active', '2026-10-30 15:20:24'),
(6, 'Department Valedictorian Badge', '', 100, 'badge', 'indigo', 'bi-mortarboard-fill', NULL, NULL, 2, 'rare', 0, 'active', '2026-10-30 15:20:37'),
(7, 'Golden Scholar Frame', 'Awarded to semester toppers and alumni.', 200, 'frame', 'frame-gold-scholar', 'bi-award-fill', 1, NULL, 1, 'legendary', 0, 'active', '2025-01-10 10:00:00'),
(8, 'Binary Ace Badge', 'Badge for Computer & IT quiz streaks.', 120, 'badge', 'sky', 'bi-cpu', 1, 1, 30, 'rare', 0, 'active', '2025-03-14 10:00:00'),
(9, 'Alumni Heritage Crest', 'Exclusive crest for graduated diploma holders.', 180, 'badge', 'amber', 'bi-mortarboard', 1, NULL, 1, 'epic', 0, 'active', '2025-06-25 10:00:00'),
(10, 'Neon Matrix Frame', 'Electric cyan glowing border.', 150, 'frame', 'frame-neon-cyan', 'bi-bounding-box', 1, NULL, 2, 'epic', 0, 'active', '2026-01-18 10:00:00'),
(11, 'Civil Blueprint Badge', 'Structural engineering mastery badge.', 110, 'badge', 'teal', 'bi-building', 1, 2, 33, 'rare', 0, 'active', '2026-02-20 10:00:00'),
(12, 'Pixel Astronaut Avatar', 'Cool space explorer avatar.', 130, 'avatar', 'https://api.dicebear.com/7.x/bottts/svg?seed=PixelAstro', 'bi-rocket-takeoff', NULL, NULL, 2, 'rare', 0, 'active', '2026-08-05 10:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `site_stats`
--

CREATE TABLE `site_stats` (
  `id` int(11) NOT NULL DEFAULT 1,
  `total_visits` int(11) NOT NULL DEFAULT 0,
  `unique_visits` int(11) NOT NULL DEFAULT 0,
  `student_visits` int(11) NOT NULL DEFAULT 0,
  `teacher_visits` int(11) NOT NULL DEFAULT 0,
  `admin_visits` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `site_stats`
--

INSERT INTO `site_stats` (`id`, `total_visits`, `unique_visits`, `student_visits`, `teacher_visits`, `admin_visits`) VALUES
(1, 19602, 1719, 12849, 4124, 2507);

-- --------------------------------------------------------

--
-- Table structure for table `student_detention_requests`
--

CREATE TABLE `student_detention_requests` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `session_id` int(11) DEFAULT NULL,
  `semester_id` int(11) NOT NULL,
  `recommended_by` int(11) NOT NULL,
  `reason` varchar(255) NOT NULL,
  `action_type` enum('detained','repeating') NOT NULL DEFAULT 'detained',
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `review_note` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_detention_requests`
--

INSERT INTO `student_detention_requests` (`id`, `student_id`, `session_id`, `semester_id`, `recommended_by`, `reason`, `action_type`, `status`, `reviewed_by`, `reviewed_at`, `review_note`, `created_at`) VALUES
(1, 34, 1, 1, 32, 'Low attendance below 75% threshold - sample review request', 'detained', 'rejected', 1, '2026-12-12 11:32:26', NULL, '2026-12-11 18:22:19'),
(2, 67, 1, 3, 31, 'Scored 20% in two consecutive core exams and missed labs.', 'detained', 'approved', 1, '2026-05-20 11:00:00', 'Approved detention for Sem 3 repeat.', '2026-05-15 10:30:00'),
(3, 68, 1, 2, 33, 'Exam proctoring violation and low coursework progress.', 'repeating', 'pending', NULL, NULL, NULL, '2026-12-23 14:15:00'),
(4, 48, 1, 1, 33, 'Attendance borderline at 68% — monitor closely before Sem 2.', 'repeating', 'pending', NULL, NULL, NULL, '2026-12-26 16:00:00'),
(5, 52, 1, 2, 33, 'Missed internal quiz due to medical leave.', 'repeating', 'rejected', 1, '2026-11-10 12:00:00', 'Medical certificate verified; student allowed reattempt.', '2026-11-08 09:40:00');

-- --------------------------------------------------------

--
-- Table structure for table `student_semester_enrollments`
--

CREATE TABLE `student_semester_enrollments` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `status` enum('active','transferred','completed') NOT NULL DEFAULT 'active',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `progression_status` enum('active','eligible_for_promotion','promoted','detained','repeating','graduation_completed','inactive') NOT NULL DEFAULT 'active',
  `enrolled_by` int(11) DEFAULT NULL,
  `enrolled_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_semester_enrollments`
--

INSERT INTO `student_semester_enrollments` (`id`, `student_id`, `session_id`, `semester_id`, `status`, `effective_from`, `effective_to`, `progression_status`, `enrolled_by`, `enrolled_at`, `updated_at`) VALUES
(13, 5, 1, 1, 'completed', '2026-07-01', '2027-02-24', 'promoted', 1, '2026-12-11 18:22:19', '2026-12-26 11:12:28'),
(14, 7, 1, 1, 'completed', '2026-07-01', '2027-02-24', 'promoted', 1, '2026-12-11 18:22:19', '2026-12-26 11:12:28'),
(15, 34, 1, 1, 'completed', '2026-07-01', '2027-02-01', 'promoted', 1, '2026-12-11 18:22:19', '2026-12-12 10:47:40'),
(16, 35, 1, 1, 'completed', '2026-07-01', '2027-02-01', 'promoted', 1, '2026-12-11 18:22:19', '2026-12-12 10:47:40'),
(17, 36, 1, 3, 'completed', '2026-07-01', '2027-02-01', 'promoted', 1, '2026-12-11 18:22:19', '2026-12-12 10:47:40'),
(18, 37, 1, 3, 'completed', '2026-07-01', '2027-02-01', 'promoted', 1, '2026-12-11 18:22:19', '2026-12-12 10:47:40'),
(19, 38, 1, 5, 'completed', '2026-07-01', '2027-02-01', 'promoted', 1, '2026-12-11 18:22:19', '2026-12-12 10:47:40'),
(20, 39, 1, 5, 'completed', '2026-07-01', '2027-02-01', 'promoted', 1, '2026-12-11 18:22:19', '2026-12-12 10:47:40'),
(21, 40, 1, 5, 'completed', '2026-07-01', '2027-02-01', 'promoted', 1, '2026-12-11 18:22:19', '2026-12-12 10:47:40'),
(22, 41, 1, 1, 'completed', '2026-07-01', '2027-02-01', 'promoted', 1, '2026-12-11 18:22:19', '2026-12-12 10:47:40'),
(23, 42, 1, 3, 'completed', '2026-07-01', '2027-02-01', 'promoted', 1, '2026-12-11 18:22:19', '2026-12-12 10:47:40'),
(24, 43, 1, 5, 'completed', '2026-07-01', '2027-02-01', 'promoted', 1, '2026-12-11 18:22:19', '2026-12-12 10:47:40'),
(25, 34, 1, 2, 'completed', '2027-02-01', '2027-07-02', 'promoted', NULL, '2026-12-12 10:47:40', '2026-12-12 10:49:56'),
(26, 35, 1, 2, 'completed', '2027-02-01', '2027-07-02', 'promoted', NULL, '2026-12-12 10:47:40', '2026-12-12 10:49:56'),
(27, 41, 1, 2, 'completed', '2027-02-01', '2027-07-02', 'promoted', NULL, '2026-12-12 10:47:40', '2026-12-12 10:49:56'),
(28, 36, 1, 4, 'completed', '2027-02-01', '2027-07-02', 'promoted', NULL, '2026-12-12 10:47:40', '2026-12-12 10:49:56'),
(29, 37, 1, 4, 'completed', '2027-02-01', '2027-07-02', 'promoted', NULL, '2026-12-12 10:47:40', '2026-12-12 10:49:56'),
(30, 42, 1, 4, 'completed', '2027-02-01', '2027-07-02', 'promoted', NULL, '2026-12-12 10:47:40', '2026-12-12 10:49:56'),
(31, 38, 1, 6, 'completed', '2027-02-01', '2027-07-02', 'graduation_completed', NULL, '2026-12-12 10:47:40', '2026-12-12 10:49:56'),
(32, 39, 1, 6, 'completed', '2027-02-01', NULL, 'graduation_completed', 1, '2026-12-12 10:47:40', '2026-12-26 11:13:22'),
(33, 40, 1, 6, 'completed', '2027-02-01', '2027-07-02', 'graduation_completed', NULL, '2026-12-12 10:47:40', '2026-12-12 10:49:56'),
(34, 43, 1, 6, 'completed', '2027-02-01', '2027-07-02', 'graduation_completed', NULL, '2026-12-12 10:47:40', '2026-12-12 10:49:56'),
(35, 34, 1, 3, 'transferred', '2027-07-02', NULL, 'promoted', NULL, '2026-12-12 10:49:56', '2026-12-27 15:59:06'),
(36, 35, 1, 3, 'transferred', '2027-07-02', NULL, 'promoted', NULL, '2026-12-12 10:49:56', '2026-12-27 15:59:06'),
(37, 41, 1, 3, 'transferred', '2027-07-02', NULL, 'promoted', NULL, '2026-12-12 10:49:56', '2026-12-27 15:59:06'),
(38, 36, 1, 5, 'transferred', '2027-07-02', NULL, 'promoted', NULL, '2026-12-12 10:49:56', '2026-12-27 15:59:06'),
(39, 37, 1, 5, 'transferred', '2027-07-02', NULL, 'promoted', NULL, '2026-12-12 10:49:56', '2026-12-27 15:59:06'),
(40, 42, 1, 5, 'completed', '2027-07-02', '2027-02-24', 'promoted', NULL, '2026-12-12 10:49:56', '2026-12-27 15:59:06'),
(43, 5, 1, 2, 'transferred', '2027-02-24', NULL, 'promoted', NULL, '2026-12-26 11:12:28', '2026-12-26 11:13:22'),
(44, 7, 1, 2, 'transferred', '2027-02-24', NULL, 'promoted', NULL, '2026-12-26 11:12:28', '2026-12-26 11:13:22'),
(45, 42, 1, 2, 'transferred', '2027-02-24', NULL, 'promoted', NULL, '2026-12-26 11:12:28', '2026-12-26 11:13:22'),
(46, 36, 1, 6, 'completed', NULL, NULL, 'graduation_completed', 1, '2026-12-26 11:13:22', '2026-12-27 15:59:06'),
(47, 37, 1, 6, 'completed', NULL, NULL, 'graduation_completed', 1, '2026-12-26 11:13:22', '2026-12-27 15:59:06'),
(48, 34, 1, 4, 'active', NULL, NULL, 'active', 1, '2026-12-26 11:13:22', '2026-12-27 15:59:06'),
(49, 35, 1, 4, 'active', NULL, NULL, 'active', 1, '2026-12-26 11:13:22', '2026-12-27 15:59:06'),
(50, 5, 1, 3, 'completed', NULL, '2028-01-01', 'promoted', 1, '2026-12-26 11:13:22', '2026-12-27 15:59:06'),
(51, 7, 1, 3, 'completed', NULL, '2028-01-01', 'promoted', 1, '2026-12-26 11:13:22', '2026-12-27 15:59:06'),
(54, 5, 1, 4, 'active', '2028-01-01', NULL, 'promoted', NULL, '2026-12-26 11:14:26', '2026-12-27 15:59:06'),
(55, 7, 1, 4, 'active', '2028-01-01', NULL, 'promoted', NULL, '2026-12-26 11:14:26', '2026-12-27 15:59:06'),
(56, 63, 4, 1, 'completed', '2024-07-01', '2024-12-01', 'promoted', 1, '2024-07-01 09:00:00', '2026-12-27 15:59:08'),
(57, 63, 4, 2, 'completed', '2025-01-01', '2025-06-01', 'promoted', 1, '2025-01-01 09:00:00', '2026-12-27 15:59:08'),
(58, 63, 4, 3, 'completed', '2025-07-01', '2025-12-01', 'promoted', 1, '2025-07-01 09:00:00', '2026-12-27 15:59:08'),
(59, 63, 4, 4, 'completed', '2026-01-01', '2026-06-01', 'promoted', 1, '2026-01-01 09:00:00', '2026-12-27 15:59:08'),
(60, 63, 4, 5, 'completed', '2026-07-01', '2026-12-01', 'promoted', 1, '2026-07-01 09:00:00', '2026-12-27 15:59:08'),
(61, 63, 4, 6, 'completed', '2027-01-01', NULL, 'graduation_completed', 1, '2027-01-01 09:00:00', '2026-12-27 15:59:08'),
(62, 64, 4, 1, 'completed', '2024-07-01', '2024-12-01', 'promoted', 1, '2024-07-01 09:00:00', '2026-12-27 15:59:08'),
(63, 64, 4, 2, 'completed', '2025-01-01', '2025-06-01', 'promoted', 1, '2025-01-01 09:00:00', '2026-12-27 15:59:08'),
(64, 64, 4, 3, 'completed', '2025-07-01', '2025-12-01', 'promoted', 1, '2025-07-01 09:00:00', '2026-12-27 15:59:08'),
(65, 64, 4, 4, 'completed', '2026-01-01', '2026-06-01', 'promoted', 1, '2026-01-01 09:00:00', '2026-12-27 15:59:08'),
(66, 64, 4, 5, 'completed', '2026-07-01', '2026-12-01', 'promoted', 1, '2026-07-01 09:00:00', '2026-12-27 15:59:08'),
(67, 64, 4, 6, 'completed', '2027-01-01', NULL, 'graduation_completed', 1, '2027-01-01 09:00:00', '2026-12-27 15:59:08'),
(68, 65, 3, 1, 'completed', '2024-07-05', '2024-12-05', 'promoted', 1, '2024-07-05 09:00:00', '2026-12-27 15:59:08'),
(69, 65, 3, 2, 'completed', '2025-01-05', '2025-06-05', 'promoted', 1, '2025-01-05 09:00:00', '2026-12-27 15:59:08'),
(70, 65, 3, 3, 'completed', '2025-07-05', '2025-12-05', 'promoted', 1, '2025-07-05 09:00:00', '2026-12-27 15:59:08'),
(71, 65, 3, 4, 'completed', '2026-01-05', '2026-06-05', 'promoted', 1, '2026-01-05 09:00:00', '2026-12-27 15:59:08'),
(72, 65, 3, 5, 'completed', '2026-07-05', '2026-12-05', 'promoted', 1, '2026-07-05 09:00:00', '2026-12-27 15:59:08'),
(73, 65, 3, 6, 'completed', '2027-01-05', NULL, 'graduation_completed', 1, '2027-01-05 09:00:00', '2026-12-27 15:59:08'),
(74, 66, 3, 1, 'completed', '2024-07-05', '2024-12-05', 'promoted', 1, '2024-07-05 09:00:00', '2026-12-27 15:59:08'),
(75, 66, 3, 2, 'completed', '2025-01-05', '2025-06-05', 'promoted', 1, '2025-01-05 09:00:00', '2026-12-27 15:59:08'),
(76, 66, 3, 3, 'completed', '2025-07-05', '2025-12-05', 'promoted', 1, '2025-07-05 09:00:00', '2026-12-27 15:59:08'),
(77, 66, 3, 4, 'completed', '2026-01-05', '2026-06-05', 'promoted', 1, '2026-01-05 09:00:00', '2026-12-27 15:59:08'),
(78, 66, 3, 5, 'completed', '2026-07-05', '2026-12-05', 'promoted', 1, '2026-07-05 09:00:00', '2026-12-27 15:59:08'),
(79, 66, 3, 6, 'completed', '2027-01-05', NULL, 'graduation_completed', 1, '2027-01-05 09:00:00', '2026-12-27 15:59:08'),
(80, 59, 1, 1, 'completed', '2024-07-08', '2024-12-08', 'promoted', 1, '2024-07-08 09:00:00', '2026-12-27 15:59:08'),
(81, 59, 1, 2, 'completed', '2025-01-08', '2025-06-08', 'promoted', 1, '2025-01-08 09:00:00', '2026-12-27 15:59:08'),
(82, 59, 1, 3, 'completed', '2025-07-08', '2025-12-08', 'promoted', 1, '2025-07-08 09:00:00', '2026-12-27 15:59:08'),
(83, 59, 1, 4, 'completed', '2026-01-08', '2026-06-08', 'promoted', 1, '2026-01-08 09:00:00', '2026-12-27 15:59:08'),
(84, 59, 1, 5, 'active', '2026-07-08', NULL, 'promoted', 1, '2026-07-08 09:00:00', '2026-12-27 15:59:08'),
(85, 60, 1, 1, 'completed', '2024-07-08', '2024-12-08', 'promoted', 1, '2024-07-08 09:00:00', '2026-12-27 15:59:08'),
(86, 60, 1, 2, 'completed', '2025-01-08', '2025-06-08', 'promoted', 1, '2025-01-08 09:00:00', '2026-12-27 15:59:08'),
(87, 60, 1, 3, 'completed', '2025-07-08', '2025-12-08', 'promoted', 1, '2025-07-08 09:00:00', '2026-12-27 15:59:08'),
(88, 60, 1, 4, 'completed', '2026-01-08', '2026-06-08', 'promoted', 1, '2026-01-08 09:00:00', '2026-12-27 15:59:08'),
(89, 60, 1, 5, 'active', '2026-07-08', NULL, 'promoted', 1, '2026-07-08 09:00:00', '2026-12-27 15:59:08'),
(90, 61, 1, 1, 'completed', '2024-07-09', '2024-12-09', 'promoted', 1, '2024-07-09 09:00:00', '2026-12-27 15:59:08'),
(91, 61, 1, 2, 'completed', '2025-01-09', '2025-06-09', 'promoted', 1, '2025-01-09 09:00:00', '2026-12-27 15:59:08'),
(92, 61, 1, 3, 'completed', '2025-07-09', '2025-12-09', 'promoted', 1, '2025-07-09 09:00:00', '2026-12-27 15:59:08'),
(93, 61, 1, 4, 'completed', '2026-01-09', '2026-06-09', 'promoted', 1, '2026-01-09 09:00:00', '2026-12-27 15:59:08'),
(94, 61, 1, 5, 'active', '2026-07-09', NULL, 'promoted', 1, '2026-07-09 09:00:00', '2026-12-27 15:59:08'),
(95, 62, 1, 1, 'completed', '2024-07-09', '2024-12-09', 'promoted', 1, '2024-07-09 09:00:00', '2026-12-27 15:59:08'),
(96, 62, 1, 2, 'completed', '2025-01-09', '2025-06-09', 'promoted', 1, '2025-01-09 09:00:00', '2026-12-27 15:59:08'),
(97, 62, 1, 3, 'completed', '2025-07-09', '2025-12-09', 'promoted', 1, '2025-07-09 09:00:00', '2026-12-27 15:59:08'),
(98, 62, 1, 4, 'completed', '2026-01-09', '2026-06-09', 'promoted', 1, '2026-01-09 09:00:00', '2026-12-27 15:59:08'),
(99, 62, 1, 5, 'active', '2026-07-09', NULL, 'promoted', 1, '2026-07-09 09:00:00', '2026-12-27 15:59:08'),
(100, 57, 1, 1, 'completed', '2025-01-12', '2025-06-12', 'promoted', 1, '2025-01-12 09:00:00', '2026-12-27 15:59:08'),
(101, 57, 1, 2, 'completed', '2025-07-12', '2025-12-12', 'promoted', 1, '2025-07-12 09:00:00', '2026-12-27 15:59:08'),
(102, 57, 1, 3, 'completed', '2026-01-12', '2026-06-12', 'promoted', 1, '2026-01-12 09:00:00', '2026-12-27 15:59:08'),
(103, 57, 1, 4, 'active', '2026-07-12', NULL, 'eligible_for_promotion', 1, '2026-07-12 09:00:00', '2026-12-27 15:59:08'),
(104, 58, 1, 1, 'completed', '2025-01-12', '2025-06-12', 'promoted', 1, '2025-01-12 09:00:00', '2026-12-27 15:59:08'),
(105, 58, 1, 2, 'completed', '2025-07-12', '2025-12-12', 'promoted', 1, '2025-07-12 09:00:00', '2026-12-27 15:59:08'),
(106, 58, 1, 3, 'completed', '2026-01-12', '2026-06-12', 'promoted', 1, '2026-01-12 09:00:00', '2026-12-27 15:59:08'),
(107, 58, 1, 4, 'active', '2026-07-12', NULL, 'eligible_for_promotion', 1, '2026-07-12 09:00:00', '2026-12-27 15:59:08'),
(108, 54, 1, 1, 'completed', '2025-07-08', '2025-12-08', 'promoted', 1, '2025-07-08 09:00:00', '2026-12-27 15:59:08'),
(109, 54, 1, 2, 'completed', '2026-01-08', '2026-06-08', 'promoted', 1, '2026-01-08 09:00:00', '2026-12-27 15:59:08'),
(110, 54, 1, 3, 'active', '2026-07-08', NULL, 'promoted', 1, '2026-07-08 09:00:00', '2026-12-27 15:59:08'),
(111, 55, 1, 1, 'completed', '2025-07-08', '2025-12-08', 'promoted', 1, '2025-07-08 09:00:00', '2026-12-27 15:59:08'),
(112, 55, 1, 2, 'completed', '2026-01-08', '2026-06-08', 'promoted', 1, '2026-01-08 09:00:00', '2026-12-27 15:59:08'),
(113, 55, 1, 3, 'active', '2026-07-08', NULL, 'promoted', 1, '2026-07-08 09:00:00', '2026-12-27 15:59:08'),
(114, 56, 1, 1, 'completed', '2025-07-09', '2025-12-09', 'promoted', 1, '2025-07-09 09:00:00', '2026-12-27 15:59:08'),
(115, 56, 1, 2, 'completed', '2026-01-09', '2026-06-09', 'promoted', 1, '2026-01-09 09:00:00', '2026-12-27 15:59:08'),
(116, 56, 1, 3, 'active', '2026-07-09', NULL, 'active', 1, '2026-07-09 09:00:00', '2026-12-27 15:59:08'),
(117, 51, 1, 1, 'completed', '2026-01-08', '2026-06-08', 'promoted', 1, '2026-01-08 09:00:00', '2026-12-27 15:59:08'),
(118, 51, 1, 2, 'active', '2026-07-08', NULL, 'promoted', 1, '2026-07-08 09:00:00', '2026-12-27 15:59:08'),
(119, 52, 1, 1, 'completed', '2026-01-08', '2026-06-08', 'promoted', 1, '2026-01-08 09:00:00', '2026-12-27 15:59:08'),
(120, 52, 1, 2, 'active', '2026-07-08', NULL, 'active', 1, '2026-07-08 09:00:00', '2026-12-27 15:59:08'),
(121, 53, 1, 1, 'completed', '2026-01-09', '2026-06-09', 'promoted', 1, '2026-01-09 09:00:00', '2026-12-27 15:59:08'),
(122, 53, 1, 2, 'active', '2026-07-09', NULL, 'promoted', 1, '2026-07-09 09:00:00', '2026-12-27 15:59:08'),
(123, 47, 1, 1, 'active', '2026-07-10', NULL, 'active', 1, '2026-07-10 09:00:00', '2026-12-27 15:59:08'),
(124, 48, 1, 1, 'active', '2026-07-10', NULL, 'active', 1, '2026-07-10 09:00:00', '2026-12-27 15:59:08'),
(125, 49, 1, 1, 'active', '2026-07-11', NULL, 'active', 1, '2026-07-11 09:00:00', '2026-12-27 15:59:08'),
(126, 50, 1, 1, 'active', '2026-07-11', NULL, 'active', 1, '2026-07-11 09:00:00', '2026-12-27 15:59:08'),
(127, 67, 1, 1, 'completed', '2025-01-15', '2025-06-15', 'promoted', 1, '2025-01-15 09:00:00', '2026-12-27 15:59:08'),
(128, 67, 1, 2, 'completed', '2025-07-15', '2025-12-15', 'promoted', 1, '2025-07-15 09:00:00', '2026-12-27 15:59:08'),
(129, 67, 1, 3, 'active', '2026-01-15', NULL, 'detained', 1, '2026-01-15 09:00:00', '2026-12-27 15:59:08'),
(130, 68, 1, 1, 'completed', '2025-07-12', '2025-12-12', 'promoted', 1, '2025-07-12 09:00:00', '2026-12-27 15:59:08'),
(131, 68, 1, 2, 'active', '2026-01-12', NULL, 'repeating', 1, '2026-01-12 09:00:00', '2026-12-27 15:59:08');

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `id` int(11) NOT NULL,
  `college_id` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `course_id` int(11) DEFAULT NULL,
  `semester_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `credits` int(11) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `college_id`, `department_id`, `course_id`, `semester_id`, `name`, `code`, `description`, `credits`, `status`, `created_at`) VALUES
(1, 1, 1, 1, 1, 'Programming in C', 'CO101', 'Fundamentals of C programming and logic building', 4, 'active', '2026-12-11 18:22:19'),
(2, 1, 1, 1, 3, 'Database Management Systems', 'CO301', 'Relational databases, SQL, and normalization', 4, 'active', '2026-12-11 18:22:19'),
(3, 1, 1, 1, 3, 'Data Structures & Algorithms', 'CO302', 'Arrays, stacks, queues, trees, and graphs', 4, 'active', '2026-12-11 18:22:19'),
(4, 1, 1, 1, 5, 'Web Development with PHP', 'CO501', 'Dynamic web apps using PHP and MySQL', NULL, 'active', '2026-12-11 18:22:19'),
(5, 1, 1, 1, 5, 'Computer Networks', 'CO502', 'OSI model, TCP/IP, routing, and security', 3, 'active', '2026-12-11 18:22:19'),
(6, 1, 2, 2, 1, 'Engineering Mechanics', 'CE101', 'Statics, dynamics, and force systems', 4, 'active', '2026-12-11 18:22:19'),
(7, 1, 2, 2, 3, 'Surveying & Leveling', 'CE301', 'Chain, compass, and theodolite surveying', 4, 'active', '2026-12-11 18:22:19'),
(8, 1, 2, 2, 5, 'Design of Structures', 'CE501', 'RCC and steel structural design basics', 4, 'active', '2026-12-11 18:22:19'),
(9, 1, 1, 1, 2, 'Object Oriented Programming (Java)', 'CO201', 'Classes, inheritance, interfaces, exceptions and collections.', 4, 'active', '2024-07-01 09:00:00'),
(10, 1, 1, 1, 4, 'Operating Systems', 'CO401', 'Processes, threads, scheduling, deadlocks and memory management.', 4, 'active', '2024-07-01 09:00:00'),
(11, 1, 1, 1, 6, 'Cyber Security & Cloud Computing', 'CO601', 'Application security, IAM, encryption and cloud deployment.', 4, 'active', '2024-07-01 09:00:00'),
(12, 1, 2, 2, 2, 'Concrete Technology', 'CE201', 'Mix design, aggregates, admixtures and durability testing.', 4, 'active', '2024-07-01 09:00:00'),
(13, 1, 2, 2, 4, 'Hydraulics & Fluid Mechanics', 'CE401', 'Flow through pipes, open channels and hydraulic machines.', 4, 'active', '2024-07-01 09:00:00'),
(14, 1, 2, 2, 6, 'Construction Project Management', 'CE601', 'CPM/PERT scheduling, estimation and site safety.', 4, 'active', '2024-07-01 09:00:00'),
(15, 1, 3, 3, 1, 'Fundamentals of IT Systems', 'IT101', 'Hardware, Linux CLI, networking basics and documentation.', 4, 'active', '2024-07-01 09:00:00'),
(16, 1, 3, 3, 3, 'Web Technologies & APIs', 'IT301', 'HTML5, CSS3, JavaScript, REST APIs and JSON design.', 4, 'active', '2024-07-01 09:00:00'),
(17, 1, 3, 3, 5, 'Cloud Infrastructure & DevOps', 'IT501', 'Containers, CI/CD basics, monitoring and backups.', 4, 'active', '2024-07-01 09:00:00'),
(18, 1, 4, 4, 1, 'Engineering Drawing & CAD', 'ME101', 'Orthographic projections, isometric views and AutoCAD fundamentals.', 4, 'active', '2024-07-01 09:00:00'),
(19, 1, 4, 4, 3, 'Thermodynamics', 'ME301', 'Laws of thermodynamics, steam tables and power cycles.', 4, 'active', '2024-07-01 09:00:00'),
(20, 1, 4, 4, 5, 'Manufacturing Processes', 'ME501', 'Casting, welding, CNC machining and metrology.', 4, 'active', '2024-07-01 09:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `teacher_handovers`
--

CREATE TABLE `teacher_handovers` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `recipient_id` int(11) NOT NULL,
  `quizzes_count` int(11) NOT NULL DEFAULT 0,
  `announcements_count` int(11) NOT NULL DEFAULT 0,
  `cosmetics_count` int(11) NOT NULL DEFAULT 0,
  `quiz_ids` text DEFAULT NULL,
  `announcement_ids` text DEFAULT NULL,
  `cosmetics_ids` text DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `status` enum('transferred','rolled_back') NOT NULL DEFAULT 'transferred',
  `transferred_at` datetime NOT NULL DEFAULT current_timestamp(),
  `rolled_back_at` datetime DEFAULT NULL,
  `rolled_back_by` int(11) DEFAULT NULL,
  `rollback_reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `teacher_handovers`
--

INSERT INTO `teacher_handovers` (`id`, `teacher_id`, `recipient_id`, `quizzes_count`, `announcements_count`, `cosmetics_count`, `quiz_ids`, `announcement_ids`, `cosmetics_ids`, `reason`, `ip_address`, `status`, `transferred_at`, `rolled_back_at`, `rolled_back_by`, `rollback_reason`) VALUES
(1, 2, 5, 4, 0, 0, '3,4,5,7', '', '', '', '::1', 'rolled_back', '2026-10-08 22:23:12', '2026-10-09 10:54:25', 1, 'Faculty account restored and rights rolled back by Administrator'),
(2, 32, 31, 2, 1, 0, '21,24', '1', '', 'End-of-year sabbatical handover for 2025-26 semester transition.', '127.0.0.1', 'transferred', '2026-06-28 16:30:00', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `teacher_subject_assignments`
--

CREATE TABLE `teacher_subject_assignments` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `assigned_by` int(11) DEFAULT NULL,
  `request_id` int(11) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `assigned_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `teacher_subject_assignments`
--

INSERT INTO `teacher_subject_assignments` (`id`, `teacher_id`, `session_id`, `semester_id`, `subject_id`, `assigned_by`, `request_id`, `status`, `assigned_at`, `updated_at`) VALUES
(1, 30, 1, 5, 4, 1, 1, 'active', '2026-12-11 18:22:19', '2026-12-11 18:22:19'),
(2, 31, 1, 3, 2, 1, 2, 'active', '2026-12-11 18:22:19', '2026-12-11 18:22:19'),
(3, 32, 1, 1, 1, 1, 3, 'active', '2026-12-11 18:22:19', '2026-12-11 18:22:19'),
(4, 33, 1, 3, 7, 1, 4, 'active', '2026-12-26 18:20:39', '2026-12-26 18:20:39'),
(5, 3, 1, 4, 4, 1, 5, 'active', '2026-12-27 13:22:49', '2026-12-27 15:59:06'),
(6, 45, 1, 3, 16, 1, 6, 'active', '2025-07-02 13:00:00', '2025-07-02 13:00:00'),
(7, 45, 1, 5, 17, 1, 7, 'active', '2026-07-02 13:00:00', '2026-07-02 13:00:00'),
(8, 46, 1, 3, 19, 1, 8, 'active', '2025-07-02 13:30:00', '2025-07-02 13:30:00'),
(9, 46, 1, 5, 20, 1, 9, 'active', '2026-07-02 13:30:00', '2026-07-02 13:30:00');

-- --------------------------------------------------------

--
-- Table structure for table `teacher_subject_requests`
--

CREATE TABLE `teacher_subject_requests` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `request_note` varchar(255) DEFAULT NULL,
  `rejection_reason` varchar(255) DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `teacher_subject_requests`
--

INSERT INTO `teacher_subject_requests` (`id`, `teacher_id`, `session_id`, `semester_id`, `subject_id`, `status`, `request_note`, `rejection_reason`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at`) VALUES
(1, 30, 1, 5, 4, 'approved', 'Teaching PHP Web Dev for Sem 5', NULL, 1, '2026-12-11 18:22:19', '2026-12-11 18:22:19', '2026-12-11 18:22:19'),
(2, 31, 1, 3, 2, 'approved', 'Teaching DBMS for Sem 3', NULL, 1, '2026-12-11 18:22:19', '2026-12-11 18:22:19', '2026-12-11 18:22:19'),
(3, 32, 1, 1, 1, 'approved', 'Teaching C Programming for Sem 1', NULL, 1, '2026-12-11 18:22:19', '2026-12-11 18:22:19', '2026-12-11 18:22:19'),
(4, 33, 1, 3, 7, 'approved', 'Requesting Surveying subject for Sem 3 Civil', NULL, 1, '2026-12-26 18:20:39', '2026-12-11 18:22:19', '2026-12-26 18:20:39'),
(5, 3, 1, 5, 5, 'approved', NULL, NULL, 1, '2026-12-27 13:22:49', '2026-12-27 13:22:35', '2026-12-27 13:22:49'),
(6, 45, 1, 3, 16, 'approved', 'Assigned Web Technologies & APIs for IT Sem 3.', NULL, 1, '2025-07-02 13:00:00', '2025-07-02 10:00:00', '2025-07-02 10:00:00'),
(7, 45, 1, 5, 17, 'approved', 'Assigned Cloud Infrastructure & DevOps for IT Sem 5.', NULL, 1, '2026-07-02 13:00:00', '2026-07-02 10:00:00', '2026-07-02 10:00:00'),
(8, 46, 1, 3, 19, 'approved', 'Assigned Thermodynamics for Mech Sem 3.', NULL, 1, '2025-07-02 13:30:00', '2025-07-02 10:30:00', '2025-07-02 10:30:00'),
(9, 46, 1, 5, 20, 'approved', 'Assigned Manufacturing Processes for Mech Sem 5.', NULL, 1, '2026-07-02 13:30:00', '2026-07-02 10:30:00', '2026-07-02 10:30:00'),
(10, 30, 1, 6, 11, 'pending', 'Requesting Cyber Security & Cloud Computing for upcoming Sem 6.', NULL, NULL, NULL, '2026-12-26 14:00:00', '2026-12-26 14:00:00'),
(11, 33, 1, 4, 13, 'pending', 'Requesting Hydraulics & Fluid Mechanics for Civil Sem 4.', NULL, NULL, NULL, '2026-12-27 09:30:00', '2026-12-27 09:30:00'),
(12, 32, 1, 4, 10, 'rejected', 'Already covered by Prof. Kunal Thanki.', 'Subject already allocated to senior faculty.', 1, '2026-12-10 14:00:00', '2026-12-10 11:00:00', '2026-12-10 11:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `tournaments`
--

CREATE TABLE `tournaments` (
  `id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `max_participants` int(11) NOT NULL DEFAULT 16,
  `status` enum('registration_open','in_progress','completed','cancelled') DEFAULT 'registration_open',
  `current_round` int(11) DEFAULT 0,
  `start_date` datetime DEFAULT NULL,
  `winner_user_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `semester_id` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `default_quiz_id` int(11) DEFAULT NULL,
  `auto_start` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tournaments`
--

INSERT INTO `tournaments` (`id`, `title`, `category_id`, `max_participants`, `status`, `current_round`, `start_date`, `winner_user_id`, `created_by`, `subject_id`, `semester_id`, `created_at`, `default_quiz_id`, `auto_start`) VALUES
(1, 'Winter Coding Championship 2026', 5, 8, 'completed', 2, '2026-12-14 18:22:19', 5, NULL, NULL, NULL, '2026-12-11 18:22:19', 16, 1),
(3, 'Spring Qualifier Cup 2027', 1, 2, 'registration_open', 0, '2027-02-05 10:00:00', NULL, 1, NULL, NULL, '2026-12-25 14:34:23', 12, 1),
(4, 'Spring Tech Knockout 2027', 1, 2, 'in_progress', 1, '2027-01-20 10:00:00', NULL, 1, NULL, NULL, '2026-12-25 14:35:38', 12, 1),
(5, 'Monsoon Code Cup 2025', 6, 8, 'completed', 2, '2025-09-10 10:00:00', 65, 30, 3, 5, '2025-09-01 09:00:00', 25, 1),
(6, 'Annual Inter-Dept Cup 2027', 7, 16, 'registration_open', 0, '2027-02-15 10:00:00', NULL, 1, 5, 5, '2026-12-20 10:00:00', 31, 1);

-- --------------------------------------------------------

--
-- Table structure for table `tournament_attempts`
--

CREATE TABLE `tournament_attempts` (
  `id` int(11) NOT NULL,
  `match_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `score` decimal(8,2) NOT NULL DEFAULT 0.00,
  `total_marks` decimal(8,2) NOT NULL DEFAULT 0.00,
  `time_seconds` int(11) DEFAULT 0,
  `answers_json` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tournament_attempts`
--

INSERT INTO `tournament_attempts` (`id`, `match_id`, `user_id`, `score`, `total_marks`, `time_seconds`, `answers_json`, `created_at`) VALUES
(1, 4, 42, 1.00, 5.00, 14, '[{\"qid\":63,\"ans\":\"C\",\"ok\":0,\"m\":0},{\"qid\":64,\"ans\":\"A\",\"ok\":1,\"m\":1},{\"qid\":65,\"ans\":\"D\",\"ok\":0,\"m\":0},{\"qid\":66,\"ans\":\"A\",\"ok\":0,\"m\":0},{\"qid\":67,\"ans\":\"D\",\"ok\":0,\"m\":0}]', '2026-12-25 14:40:18'),
(2, 4, 7, 2.00, 5.00, 14, '[{\"qid\":63,\"ans\":\"A\",\"ok\":1,\"m\":1},{\"qid\":64,\"ans\":\"B\",\"ok\":0,\"m\":0},{\"qid\":65,\"ans\":\"A\",\"ok\":1,\"m\":1},{\"qid\":66,\"ans\":\"D\",\"ok\":0,\"m\":0},{\"qid\":67,\"ans\":\"D\",\"ok\":0,\"m\":0}]', '2026-12-25 14:40:45'),
(3, 5, 65, 25.00, 25.00, 92, '{}', '2025-09-12 11:20:00'),
(4, 5, 60, 20.00, 25.00, 110, '{}', '2025-09-12 11:20:00'),
(5, 6, 59, 20.00, 25.00, 98, '{}', '2025-09-12 11:20:00'),
(6, 6, 34, 15.00, 25.00, 125, '{}', '2025-09-12 11:20:00'),
(7, 7, 65, 25.00, 25.00, 88, '{}', '2025-09-12 11:20:00'),
(8, 7, 59, 20.00, 25.00, 94, '{}', '2025-09-12 11:20:00');

-- --------------------------------------------------------

--
-- Table structure for table `tournament_matches`
--

CREATE TABLE `tournament_matches` (
  `id` int(11) NOT NULL,
  `tournament_id` int(11) NOT NULL,
  `round_number` int(11) NOT NULL,
  `player1_id` int(11) NOT NULL,
  `player2_id` int(11) DEFAULT NULL,
  `match_quiz_id` int(11) NOT NULL,
  `winner_id` int(11) DEFAULT NULL,
  `p1_score` decimal(8,2) DEFAULT NULL,
  `p2_score` decimal(8,2) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tournament_matches`
--

INSERT INTO `tournament_matches` (`id`, `tournament_id`, `round_number`, `player1_id`, `player2_id`, `match_quiz_id`, `winner_id`, `p1_score`, `p2_score`, `created_at`) VALUES
(1, 1, 1, 39, 5, 7, 5, NULL, NULL, '2026-12-12 12:04:55'),
(2, 1, 1, 36, 37, 7, 36, NULL, NULL, '2026-12-12 12:04:55'),
(3, 1, 2, 5, 36, 4, 5, NULL, NULL, '2026-12-12 12:06:31'),
(4, 4, 1, 7, 42, 12, 7, 2.00, 1.00, '2026-12-25 14:40:01'),
(5, 5, 1, 65, 60, 25, 65, 25.00, 20.00, '2025-09-10 10:15:00'),
(6, 5, 1, 59, 34, 25, 59, 20.00, 15.00, '2025-09-10 10:15:00'),
(7, 5, 2, 65, 59, 25, 65, 25.00, 20.00, '2025-09-12 11:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `tournament_participants`
--

CREATE TABLE `tournament_participants` (
  `id` int(11) NOT NULL,
  `tournament_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `registered_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tournament_participants`
--

INSERT INTO `tournament_participants` (`id`, `tournament_id`, `user_id`, `registered_at`) VALUES
(2, 1, 39, '2026-12-11 18:22:19'),
(3, 1, 36, '2026-12-11 18:22:19'),
(4, 1, 37, '2026-12-11 18:22:19'),
(7, 1, 5, '2026-12-12 12:04:20'),
(8, 4, 7, '2026-12-25 14:35:58'),
(9, 4, 42, '2026-12-25 14:39:56'),
(10, 5, 65, '2025-09-05 12:00:00'),
(11, 5, 59, '2025-09-05 12:00:00'),
(12, 5, 60, '2025-09-05 12:00:00'),
(13, 5, 34, '2025-09-05 12:00:00'),
(14, 6, 5, '2026-12-24 14:00:00'),
(15, 6, 7, '2026-12-24 14:00:00'),
(16, 6, 54, '2026-12-24 14:00:00'),
(17, 6, 57, '2026-12-24 14:00:00'),
(18, 6, 59, '2026-12-24 14:00:00'),
(19, 6, 60, '2026-12-24 14:00:00'),
(20, 6, 61, '2026-12-24 14:00:00'),
(21, 6, 62, '2026-12-24 14:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `google_subject` varchar(255) DEFAULT NULL,
  `role` enum('admin','user','teacher') NOT NULL DEFAULT 'user',
  `role_id` int(11) DEFAULT NULL,
  `college_id` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `class` varchar(60) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `device_token` varchar(64) DEFAULT NULL,
  `device_info` varchar(255) DEFAULT NULL,
  `account_status` enum('pending','approved','rejected','suspended','inactive') NOT NULL DEFAULT 'approved',
  `course_id` int(11) DEFAULT NULL,
  `semester_id` int(11) DEFAULT NULL,
  `progression_status` enum('active','eligible_for_promotion','promoted','detained','repeating','graduation_completed','inactive') NOT NULL DEFAULT 'active',
  `quiz_blocked` tinyint(1) NOT NULL DEFAULT 0,
  `quiz_block_reason` varchar(255) DEFAULT NULL,
  `quiz_blocked_by` int(11) DEFAULT NULL,
  `quiz_blocked_at` datetime DEFAULT NULL,
  `session_id` int(11) DEFAULT NULL,
  `force_password_change` tinyint(1) NOT NULL DEFAULT 0,
  `last_login_at` datetime DEFAULT NULL,
  `session_version` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `google_subject`, `role`, `role_id`, `college_id`, `department_id`, `class`, `created_at`, `device_token`, `device_info`, `account_status`, `course_id`, `semester_id`, `progression_status`, `quiz_blocked`, `quiz_block_reason`, `quiz_blocked_by`, `quiz_blocked_at`, `session_id`, `force_password_change`, `last_login_at`, `session_version`) VALUES
(1, 'Naitik', 'ngohel009@gmail.com', '$2y$10$Fm2P8MVFq.R0RV0i6sFF0.GO4OR4k6AjZ6e3.ovY11n0obbFfh61e', NULL, 'admin', 1, NULL, NULL, NULL, '2026-09-12 15:16:42', '0e11aeeac4801ddb9ff65be055230da263a6ff184ee544ac418ce0694c339793', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 @ ::1', 'approved', NULL, NULL, 'active', 0, NULL, NULL, NULL, NULL, 0, '2026-12-28 19:00:29', 1),
(2, 'Naitik Gohel', 'naitikgohel2009@gmail.com', '$2y$10$mvaGhx9aJpSZB2BygHTPCeuhlynxtgYKyBmtQ0UjD0nmr5eBuQNbS', NULL, 'admin', 1, 1, 1, NULL, '2026-09-12 15:32:29', '1af245bb332eb691d8e942c58b4f63f0f2ee6c8a70a85a4f377f1d5b0fc534eb', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 @ ::1', 'approved', NULL, NULL, 'active', 0, NULL, NULL, NULL, NULL, 0, '2026-11-04 21:51:57', 3),
(3, 'Harsh', 'joshiharsh1974@gmail.com', '$2y$10$HN9nHK8LIZ3NZoa7Om8C/eLG4Tt9jxivTA9n/yS37oMiwqCTZK4Aq', NULL, 'teacher', 2, 1, 1, 'Sem 1', '2026-09-12 15:35:15', NULL, NULL, 'approved', NULL, NULL, 'active', 0, NULL, NULL, NULL, NULL, 0, '2026-12-27 21:08:29', 4),
(5, 'Harsh', 'harsh.joshi1911@gmail.com', '$2y$10$rTjWDkaSZpju5X5d2t6TjugI2B7zMo7ExD.mMoK6NVBrKM2F9rD4q', NULL, 'user', 3, 1, 1, 'Sem 4', '2026-10-08 22:20:00', '8ae0ab36267653e53d7bfc5e7277bf57022f2518b258577d89fc0007335a5a72', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Mobile Safari/537.36 @ 152.59.33.141', 'approved', 1, 4, 'promoted', 0, NULL, NULL, NULL, 1, 0, '2026-12-28 10:08:08', 2),
(7, 'Bibek', 'bibekchavda@gmail.com', '$2y$10$8O/QxK1neW.3uTRvCBKk4Oc55wF0ny3lOGqCUlIh.fW7RkKgC9eIW', NULL, 'user', 3, 1, 1, 'Sem 4', '2026-10-09 11:44:44', '1f99a8b81a86f05f37ae106921e13da2f70e74ff60e205f5157aeaf5e6b1e4c1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 @ ::1', 'approved', 1, 4, 'promoted', 0, NULL, NULL, NULL, 1, 0, '2026-12-25 14:26:56', 2),
(15, 'Aaryan', 'aryanbharkhada06@gmail.com', '$2y$10$wCLPlnXYXQjDP31ZgkIrK.OPNgyhRJlhg14wT0L2WlythNUtnfpye', NULL, 'teacher', 2, 1, 1, 'All', '2026-12-10 19:17:58', '5e6ed5ae1a12e4505bf355bc89065e7065dd17163cfe81ff96d17c7f025c5ace', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 @ ::1', 'approved', NULL, NULL, 'active', 0, NULL, NULL, NULL, NULL, 0, '2026-12-12 11:44:52', 0),
(30, 'Prof. Kunal Thanki', 'kunal.teacher@quizcraft.test', '$2y$12$IzuEdN.8GeARbRYnRAnKz.bsk2QmXNsdLwVT3pwtqhC1mnfzqsn/q', NULL, 'teacher', 2, 1, 1, 'Sem 5', '2026-12-11 18:22:19', NULL, NULL, 'approved', 1, 5, 'active', 0, NULL, NULL, NULL, 1, 0, NULL, 0),
(31, 'Prof. Priya Mehta', 'priya.teacher@quizcraft.test', '$2y$12$IzuEdN.8GeARbRYnRAnKz.bsk2QmXNsdLwVT3pwtqhC1mnfzqsn/q', NULL, 'teacher', 2, 1, 1, 'Sem 3', '2026-12-11 18:22:19', NULL, NULL, 'approved', 1, 3, 'active', 0, NULL, NULL, NULL, 1, 0, NULL, 0),
(32, 'Prof. Rajesh Patel', 'rajesh.teacher@quizcraft.test', '$2y$12$IzuEdN.8GeARbRYnRAnKz.bsk2QmXNsdLwVT3pwtqhC1mnfzqsn/q', NULL, 'teacher', 2, 1, 1, 'Sem 1', '2026-12-11 18:22:19', NULL, NULL, 'approved', 1, 1, 'active', 0, NULL, NULL, NULL, 1, 0, NULL, 0),
(33, 'Prof. Sneha Jadeja', 'sneha.teacher@quizcraft.test', '$2y$12$IzuEdN.8GeARbRYnRAnKz.bsk2QmXNsdLwVT3pwtqhC1mnfzqsn/q', NULL, 'teacher', 2, 1, 2, 'Sem 3', '2026-12-11 18:22:19', NULL, NULL, 'approved', 2, 3, 'active', 0, NULL, NULL, NULL, 1, 0, NULL, 0),
(34, 'Aarav Shah', 'aarav.student@quizcraft.test', '$2y$10$vzEgxglZjj.dtOnTt3zVPOUKE7vE4M8My9jJFlNp5EH6o00b2/RR.', NULL, 'user', 3, 1, 1, 'Sem 4', '2026-12-11 18:22:19', 'e87f99ad07f40ec007f6197ed8a12e26ecea67002f4fbe9d1a19b736e3c73a55', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0 @ ::1', 'approved', 1, 4, 'promoted', 0, NULL, NULL, NULL, 1, 0, '2026-12-27 13:44:10', 1),
(35, 'Diya Parmar', 'diya.student@quizcraft.test', '$2y$12$IzuEdN.8GeARbRYnRAnKz.bsk2QmXNsdLwVT3pwtqhC1mnfzqsn/q', NULL, 'user', 3, 1, 1, 'Sem 4', '2026-12-11 18:22:19', NULL, NULL, 'approved', 1, 4, 'promoted', 0, NULL, NULL, NULL, 1, 0, NULL, 0),
(36, 'Rohan Solanki', 'rohan.student@quizcraft.test', '$2y$12$IzuEdN.8GeARbRYnRAnKz.bsk2QmXNsdLwVT3pwtqhC1mnfzqsn/q', NULL, 'user', 3, 1, 1, 'Sem 6', '2026-12-11 18:22:19', NULL, NULL, 'approved', 1, 6, 'graduation_completed', 0, NULL, NULL, NULL, 1, 0, NULL, 0),
(37, 'Meera Gohil', 'meera.student@quizcraft.test', '$2y$12$S7/cP77zHwBfbhuhO0eaWuK/sIkXk/VJXdslnNX3qDrSs.EgdHE5C', NULL, 'user', 3, 1, 1, 'Sem 6', '2026-12-11 18:22:19', '91445e11c5bbf48b62701149c2c706e0aa28e0de4dd8e22ebe02ff53df193259', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Mobile Safari/537.36 @ 152.59.33.46', 'approved', 1, 6, 'graduation_completed', 0, NULL, NULL, NULL, 1, 0, '2026-12-28 10:12:31', 1),
(38, 'Kabir Rathod', 'kabir.student@quizcraft.test', '$2y$12$IzuEdN.8GeARbRYnRAnKz.bsk2QmXNsdLwVT3pwtqhC1mnfzqsn/q', NULL, 'user', 3, 1, 1, 'Sem 6', '2026-12-11 18:22:19', NULL, NULL, 'approved', 1, 6, 'graduation_completed', 0, NULL, NULL, NULL, 1, 0, NULL, 0),
(39, 'Ananya Chauhan', 'ananya.student@quizcraft.test', '$2y$12$IzuEdN.8GeARbRYnRAnKz.bsk2QmXNsdLwVT3pwtqhC1mnfzqsn/q', NULL, 'user', 3, 1, 1, 'Sem 6', '2026-12-11 18:22:19', NULL, NULL, 'approved', 1, 6, 'graduation_completed', 0, NULL, NULL, NULL, 1, 0, NULL, 0),
(40, 'Vivaan Modha', 'vivaan.student@quizcraft.test', '$2y$12$IzuEdN.8GeARbRYnRAnKz.bsk2QmXNsdLwVT3pwtqhC1mnfzqsn/q', NULL, 'user', 3, 1, 1, 'Sem 6', '2026-12-11 18:22:19', NULL, NULL, 'approved', 1, 6, 'graduation_completed', 0, NULL, NULL, NULL, 1, 0, NULL, 0),
(41, 'Karan Vaghela', 'karan.student@quizcraft.test', '$2y$12$IzuEdN.8GeARbRYnRAnKz.bsk2QmXNsdLwVT3pwtqhC1mnfzqsn/q', NULL, 'user', 3, 1, 1, 'Sem 2', '2026-12-11 18:22:19', NULL, NULL, 'approved', 1, 2, 'promoted', 0, NULL, NULL, NULL, 1, 0, NULL, 0),
(42, 'Nisha Odedra', 'nisha.student@quizcraft.test', '$2y$10$tuvs81LDeHeKiVciVXrEuuDnYpy7OQkYcPIMI63fc4K2.Ofbx9Cwy', NULL, 'user', 3, 1, 1, 'Sem 3', '2026-12-11 18:22:19', 'f507e4bd188a7b036788cd0f74d310ed51ef1edccdbaab078c0c66669a89dbb7', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 @ ::1', 'approved', 1, 3, 'promoted', 0, NULL, NULL, NULL, 1, 0, '2026-12-25 14:39:48', 1),
(43, 'Devanshi Mori', 'devanshi.student@quizcraft.test', '$2y$12$IzuEdN.8GeARbRYnRAnKz.bsk2QmXNsdLwVT3pwtqhC1mnfzqsn/q', NULL, 'user', 3, 1, 2, 'Sem 6', '2026-12-11 18:22:19', NULL, NULL, 'approved', 2, 6, 'graduation_completed', 0, NULL, NULL, NULL, 1, 0, NULL, 0),
(44, 'Dr. Jayesh Bhatt', 'admin.gpp@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'admin', 1, 1, 1, NULL, '2024-06-20 09:00:00', NULL, NULL, 'approved', NULL, NULL, 'active', 0, NULL, NULL, NULL, 1, 0, '2026-12-26 17:45:00', 0),
(45, 'Prof. Dhruv Solanki', 'dhruv.teacher@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'teacher', 2, 1, 3, 'Sem 3', '2024-07-01 10:00:00', NULL, NULL, 'approved', 3, 3, 'active', 0, NULL, NULL, NULL, 1, 0, '2026-12-27 09:15:00', 0),
(46, 'Prof. Neha Trivedi', 'neha.teacher@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'teacher', 2, 1, 4, 'Sem 3', '2024-07-01 10:15:00', NULL, NULL, 'approved', 4, 3, 'active', 0, NULL, NULL, NULL, 1, 0, '2026-12-26 16:05:00', 0),
(47, 'Riya Makwana', 'riya.sem1@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 1, 'Sem 1', '2026-07-10 10:10:00', NULL, NULL, 'approved', 1, 1, 'active', 0, NULL, NULL, NULL, 1, 0, '2026-12-26 20:10:00', 0),
(48, 'Meet Jadeja', 'meet.sem1@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 2, 'Sem 1', '2026-07-10 10:25:00', NULL, NULL, 'approved', 2, 1, 'active', 0, NULL, NULL, NULL, 1, 0, '2026-12-25 18:40:00', 0),
(49, 'Pooja Goswami', 'pooja.sem1@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 3, 'Sem 1', '2026-07-11 09:40:00', NULL, NULL, 'approved', 3, 1, 'active', 0, NULL, NULL, NULL, 1, 0, '2026-12-26 12:15:00', 0),
(50, 'Yash Chauhan', 'yash.sem1@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 4, 'Sem 1', '2026-07-11 11:05:00', NULL, NULL, 'approved', 4, 1, 'active', 0, NULL, NULL, NULL, 1, 0, '2026-12-24 15:20:00', 0),
(51, 'Snehal Vyas', 'snehal.sem2@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 1, 'Sem 2', '2026-01-08 09:30:00', NULL, NULL, 'approved', 1, 2, 'promoted', 0, NULL, NULL, NULL, 1, 0, '2026-12-26 19:00:00', 0),
(52, 'Harshil Dave', 'harshil.sem2@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 2, 'Sem 2', '2026-01-08 10:00:00', NULL, NULL, 'approved', 2, 2, 'active', 0, NULL, NULL, NULL, 1, 0, '2026-12-23 11:20:00', 0),
(53, 'Tanvi Joshi', 'tanvi.sem2@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 3, 'Sem 2', '2026-01-09 11:15:00', NULL, NULL, 'approved', 3, 2, 'promoted', 0, NULL, NULL, NULL, 1, 0, '2026-12-26 14:40:00', 0),
(54, 'Siddharth Patel', 'siddharth.sem3@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 3, 'Sem 3', '2025-07-08 09:00:00', NULL, NULL, 'approved', 3, 3, 'promoted', 0, NULL, NULL, NULL, 1, 0, '2026-12-27 08:30:00', 0),
(55, 'Mansi Rathod', 'mansi.sem3@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 4, 'Sem 3', '2025-07-08 09:20:00', NULL, NULL, 'approved', 4, 3, 'promoted', 0, NULL, NULL, NULL, 1, 0, '2026-12-25 16:50:00', 0),
(56, 'Jaydeep Parmar', 'jaydeep.sem3@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 2, 'Sem 3', '2025-07-09 10:15:00', NULL, NULL, 'approved', 2, 3, 'active', 0, NULL, NULL, NULL, 1, 0, '2026-12-22 10:05:00', 0),
(57, 'Priyanshi Solanki', 'priyanshi.sem4@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 3, 'Sem 4', '2025-01-12 09:00:00', NULL, NULL, 'approved', 3, 4, 'eligible_for_promotion', 0, NULL, NULL, NULL, 1, 0, '2026-12-26 21:10:00', 0),
(58, 'Omkar Vala', 'omkar.sem4@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 4, 'Sem 4', '2025-01-12 09:30:00', NULL, NULL, 'approved', 4, 4, 'eligible_for_promotion', 0, NULL, NULL, NULL, 1, 0, '2026-12-24 13:20:00', 0),
(59, 'Krishnaba Jadeja', 'krishna.sem5@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 1, 'Sem 5', '2024-07-08 09:00:00', NULL, NULL, 'approved', 1, 5, 'promoted', 0, NULL, NULL, NULL, 1, 0, '2026-12-27 10:15:00', 0),
(60, 'Vivek Bapodara', 'vivek.sem5@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 1, 'Sem 5', '2024-07-08 09:15:00', NULL, NULL, 'approved', 1, 5, 'promoted', 0, NULL, NULL, NULL, 1, 0, '2026-12-26 15:40:00', 0),
(61, 'Isha Tank', 'isha.sem5@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 3, 'Sem 5', '2024-07-09 10:00:00', NULL, NULL, 'approved', 3, 5, 'promoted', 0, NULL, NULL, NULL, 1, 0, '2026-12-26 18:10:00', 0),
(62, 'Raghav Joshi', 'raghav.sem5@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 4, 'Sem 5', '2024-07-09 10:20:00', NULL, NULL, 'approved', 4, 5, 'promoted', 0, NULL, NULL, NULL, 1, 0, '2026-12-25 12:30:00', 0),
(63, 'Parth Pandya', 'parth.alumni25@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 1, 'Sem 6', '2024-07-01 09:00:00', NULL, NULL, 'approved', 1, 6, 'graduation_completed', 0, NULL, NULL, NULL, 4, 0, '2025-06-28 19:00:00', 0),
(64, 'Krutika Barot', 'krutika.alumni25@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 2, 'Sem 6', '2024-07-01 09:10:00', NULL, NULL, 'approved', 2, 6, 'graduation_completed', 0, NULL, NULL, NULL, 4, 0, '2025-06-29 14:20:00', 0),
(65, 'Nikhil Sondarva', 'nikhil.alumni26@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 1, 'Sem 6', '2024-07-05 09:00:00', NULL, NULL, 'approved', 1, 6, 'graduation_completed', 0, NULL, NULL, NULL, 3, 0, '2026-06-25 18:10:00', 0),
(66, 'Bhumi Kakkad', 'bhumi.alumni26@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 3, 'Sem 6', '2024-07-05 09:20:00', NULL, NULL, 'approved', 3, 6, 'graduation_completed', 0, NULL, NULL, NULL, 3, 0, '2026-06-27 16:40:00', 0),
(67, 'Akash Rathore', 'akash.detained@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 1, 'Sem 3', '2025-01-15 10:00:00', NULL, NULL, 'approved', 1, 3, 'detained', 0, NULL, NULL, NULL, 1, 0, '2026-12-20 11:00:00', 0),
(68, 'Sagar Chavda', 'sagar.blocked@quizcraft.test', '$2y$10$hLAkqUbsFzkRplcI5Q1e8OGh2Q6crLMo9RmH/FZyF69PwAPZHmRpu', NULL, 'user', 3, 1, 2, 'Sem 2', '2025-07-12 10:30:00', NULL, NULL, 'approved', 2, 2, 'repeating', 1, 'Repeated tab-switch & webcam motion violation during Mid-Sem Exam.', 1, '2026-12-21 10:15:00', 1, 0, '2026-12-21 09:45:00', 0);

-- --------------------------------------------------------

--
-- Table structure for table `user_achievements`
--

CREATE TABLE `user_achievements` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `achievement_id` int(11) NOT NULL,
  `unlocked_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_achievements`
--

INSERT INTO `user_achievements` (`id`, `user_id`, `achievement_id`, `unlocked_at`) VALUES
(1, 3, 1, '2026-09-12 16:01:41'),
(2, 3, 8, '2026-09-13 11:31:00'),
(3, 3, 3, '2026-09-13 15:08:29'),
(4, 3, 2, '2026-09-13 15:08:29'),
(5, 3, 7, '2026-09-13 15:08:29'),
(7, 7, 1, '2026-10-29 18:35:51'),
(8, 7, 8, '2026-10-29 18:40:02'),
(10, 5, 1, '2026-11-04 23:52:15'),
(11, 5, 9, '2026-12-12 11:35:59'),
(12, 5, 3, '2026-12-12 11:41:29'),
(13, 5, 8, '2026-12-12 12:01:54'),
(14, 47, 1, '2026-10-20 14:30:00'),
(15, 47, 2, '2026-10-20 14:30:00'),
(16, 49, 2, '2026-10-20 14:30:00'),
(17, 49, 3, '2026-10-20 14:30:00'),
(18, 51, 3, '2026-10-20 14:30:00'),
(19, 51, 4, '2026-10-20 14:30:00'),
(20, 53, 4, '2026-10-20 14:30:00'),
(21, 53, 5, '2026-10-20 14:30:00'),
(22, 54, 5, '2026-10-20 14:30:00'),
(23, 54, 6, '2026-10-20 14:30:00'),
(24, 57, 6, '2026-10-20 14:30:00'),
(25, 57, 7, '2026-10-20 14:30:00'),
(26, 58, 7, '2026-10-20 14:30:00'),
(27, 58, 8, '2026-10-20 14:30:00'),
(28, 59, 8, '2026-10-20 14:30:00'),
(29, 59, 9, '2026-10-20 14:30:00'),
(30, 59, 10, '2026-10-20 14:30:00'),
(31, 59, 1, '2026-10-20 14:30:00'),
(32, 60, 9, '2026-10-20 14:30:00'),
(33, 60, 10, '2026-10-20 14:30:00'),
(34, 61, 10, '2026-10-20 14:30:00'),
(35, 61, 1, '2026-10-20 14:30:00'),
(36, 62, 1, '2026-10-20 14:30:00'),
(37, 62, 2, '2026-10-20 14:30:00'),
(38, 63, 2, '2025-05-15 12:00:00'),
(39, 63, 3, '2025-05-15 12:00:00'),
(40, 63, 4, '2025-05-15 12:00:00'),
(41, 63, 5, '2025-05-15 12:00:00'),
(42, 64, 3, '2025-05-15 12:00:00'),
(43, 64, 4, '2025-05-15 12:00:00'),
(44, 64, 5, '2025-05-15 12:00:00'),
(45, 64, 6, '2025-05-15 12:00:00'),
(46, 65, 4, '2025-05-15 12:00:00'),
(47, 65, 5, '2025-05-15 12:00:00'),
(48, 65, 6, '2025-05-15 12:00:00'),
(49, 65, 7, '2025-05-15 12:00:00'),
(50, 66, 5, '2025-05-15 12:00:00'),
(51, 66, 6, '2025-05-15 12:00:00'),
(52, 66, 7, '2025-05-15 12:00:00'),
(53, 66, 8, '2025-05-15 12:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `user_inventory`
--

CREATE TABLE `user_inventory` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `purchased_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_inventory`
--

INSERT INTO `user_inventory` (`id`, `user_id`, `item_id`, `purchased_at`) VALUES
(2, 2, 4, '2026-10-30 15:19:19'),
(3, 2, 2, '2026-10-30 15:19:30'),
(7, 59, 7, '2026-09-15 12:00:00'),
(8, 59, 8, '2026-09-15 12:00:00'),
(9, 60, 8, '2026-09-15 12:00:00'),
(10, 63, 9, '2026-09-15 12:00:00'),
(11, 64, 9, '2026-09-15 12:00:00'),
(12, 65, 9, '2026-09-15 12:00:00'),
(13, 65, 7, '2026-09-15 12:00:00'),
(14, 66, 9, '2026-09-15 12:00:00'),
(15, 54, 10, '2026-09-15 12:00:00'),
(16, 57, 10, '2026-09-15 12:00:00'),
(17, 58, 12, '2026-09-15 12:00:00'),
(18, 62, 12, '2026-09-15 12:00:00'),
(19, 5, 5, '2026-09-15 12:00:00'),
(20, 7, 6, '2026-09-15 12:00:00'),
(21, 47, 2, '2026-09-15 12:00:00'),
(22, 49, 4, '2026-09-15 12:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `user_mastery`
--

CREATE TABLE `user_mastery` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `mastery_percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_mastery`
--

INSERT INTO `user_mastery` (`id`, `user_id`, `category_id`, `mastery_percentage`, `updated_at`) VALUES
(1, 3, 1, 17.50, '2026-09-13 15:08:29'),
(4, 3, 2, 20.00, '2026-09-13 11:31:00'),
(7, 7, 4, 0.00, '2026-10-29 18:35:51'),
(8, 7, 3, 20.00, '2026-10-29 18:40:02'),
(13, 5, 5, 8.00, '2026-12-12 12:01:54'),
(24, 5, 1, 40.00, '2026-12-27 14:04:44'),
(26, 34, 1, 10.00, '2026-12-27 14:57:18'),
(28, 59, 6, 94.50, '2026-12-26 18:00:00'),
(29, 59, 7, 90.00, '2026-12-26 18:00:00'),
(30, 60, 6, 82.00, '2026-12-26 18:00:00'),
(31, 60, 7, 78.50, '2026-12-26 18:00:00'),
(32, 61, 6, 86.00, '2026-12-26 18:00:00'),
(33, 62, 8, 88.50, '2026-12-26 18:00:00'),
(34, 63, 6, 96.00, '2026-12-26 18:00:00'),
(35, 63, 7, 92.00, '2026-12-26 18:00:00'),
(36, 64, 8, 84.00, '2026-12-26 18:00:00'),
(37, 65, 6, 95.00, '2026-12-26 18:00:00'),
(38, 65, 7, 91.50, '2026-12-26 18:00:00'),
(39, 66, 6, 89.00, '2026-12-26 18:00:00'),
(40, 54, 6, 87.00, '2026-12-26 18:00:00'),
(41, 57, 6, 91.00, '2026-12-26 18:00:00'),
(42, 57, 7, 85.00, '2026-12-26 18:00:00'),
(43, 58, 8, 80.00, '2026-12-26 18:00:00'),
(44, 47, 6, 76.00, '2026-12-26 18:00:00'),
(45, 49, 6, 81.00, '2026-12-26 18:00:00'),
(46, 51, 6, 79.00, '2026-12-26 18:00:00'),
(47, 53, 6, 84.00, '2026-12-26 18:00:00'),
(48, 55, 8, 77.50, '2026-12-26 18:00:00'),
(49, 56, 8, 75.00, '2026-12-26 18:00:00'),
(50, 48, 8, 62.00, '2026-12-26 18:00:00'),
(51, 50, 8, 60.00, '2026-12-26 18:00:00'),
(52, 67, 6, 32.00, '2026-12-26 18:00:00'),
(53, 68, 6, 28.00, '2026-12-26 18:00:00'),
(54, 5, 6, 84.00, '2026-12-26 18:00:00'),
(55, 7, 7, 72.00, '2026-12-26 18:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `user_profiles`
--

CREATE TABLE `user_profiles` (
  `user_id` int(11) NOT NULL,
  `enrollment_number` varchar(50) DEFAULT NULL,
  `mobile_number` varchar(20) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `address` text DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `avatar` varchar(255) DEFAULT 'default.png',
  `avatar_frame` varchar(100) DEFAULT NULL,
  `active_badge_id` int(11) DEFAULT NULL,
  `xp` int(11) NOT NULL DEFAULT 0,
  `coins` int(11) NOT NULL DEFAULT 0,
  `level` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_profiles`
--

INSERT INTO `user_profiles` (`user_id`, `enrollment_number`, `mobile_number`, `dob`, `address`, `bio`, `avatar`, `avatar_frame`, `active_badge_id`, `xp`, `coins`, `level`) VALUES
(1, NULL, '9870005043', '2026-12-15', 'porbandar', 'ghgfhgfhgfhjhgjhg', 'default.png', NULL, NULL, 0, 0, 1),
(2, NULL, '1234567889', '2026-08-30', 'avb', '0 [Account permanently closed & handed over on 2026-10-08 22:23:12] [Rights rolled back & account reactivated by Administrator on 2026-10-09 10:54:25]', 'https://api.dicebear.com/7.x/notionists/svg?seed=ThinkerNotion', NULL, NULL, 0, 1000, 1),
(3, '246270307039', '1234567889', '2026-09-23', 'Porbandar', '0', 'uploads/photos/beba09d15a6491740b9eab1e0c1763cb7c616b3e.png', NULL, NULL, 1545, 1980, 1),
(5, '246270307011', '1212232334', '2026-10-07', '', '0', 'default.png', NULL, NULL, 1560, 835, 1),
(7, NULL, NULL, NULL, NULL, '0', 'https://api.dicebear.com/7.x/avataaars/svg?seed=Bibek', 'frame-neon-blue', NULL, 745, 405, 1),
(15, NULL, '9316165420', '2026-12-08', '', '', 'default.png', NULL, NULL, 0, 0, 1),
(30, '2400001001', '9870003690', NULL, NULL, 'Faculty member at Government Polytechnic, Porbandar.', 'default.png', NULL, NULL, 0, 0, 1),
(31, '2400001002', '9870003813', NULL, NULL, 'Faculty member at Government Polytechnic, Porbandar.', 'default.png', NULL, NULL, 0, 0, 1),
(32, '2400001003', '9870003936', NULL, NULL, 'Faculty member at Government Polytechnic, Porbandar.', 'default.png', NULL, NULL, 0, 0, 1),
(33, '2400002001', '9870004059', NULL, NULL, 'Faculty member at Government Polytechnic, Porbandar.', 'default.png', NULL, NULL, 0, 0, 1),
(34, '246270307001', '9870004182', NULL, NULL, 'Diploma Engineering student.', 'default.png', NULL, NULL, 510, 250, 1),
(35, '246270307002', '9870004305', NULL, NULL, 'Diploma Engineering student.', 'default.png', NULL, NULL, 475, 250, 2),
(36, '246270307003', '9870004428', NULL, NULL, 'Diploma Engineering student.', 'default.png', NULL, NULL, 640, 325, 3),
(37, '246270307004', '9870004551', NULL, NULL, 'Diploma Engineering student.', 'default.png', NULL, NULL, 655, 335, 3),
(38, '246270307005', '9870004674', NULL, NULL, 'Diploma Engineering student.', 'default.png', NULL, NULL, 670, 340, 3),
(39, '246270307006', '9870004797', NULL, NULL, 'Diploma Engineering student.', 'default.png', NULL, NULL, 785, 395, 3),
(40, '246270307007', '9870004920', NULL, NULL, 'Diploma Engineering student.', 'default.png', NULL, NULL, 800, 400, 4),
(41, '246270306001', '9870005043', NULL, NULL, 'Diploma Engineering student.', 'default.png', NULL, NULL, 865, 430, 4),
(42, '246270306002', '9870005166', NULL, NULL, 'Diploma Engineering student.', 'default.png', NULL, NULL, 930, 460, 4),
(43, '246270306003', '9870005289', NULL, NULL, 'Diploma Engineering student.', 'default.png', NULL, NULL, 995, 490, 4),
(44, 'ADM-GPP-02', '9825011223', '1982-04-12', 'Porbandar, Gujarat', 'Academic Coordinator overseeing diploma departments.', 'default.png', NULL, NULL, 0, 500, 5),
(45, 'FAC-IT-01', '9825112233', '1989-08-19', 'Porbandar, Gujarat', 'IT faculty specializing in Web APIs and Cloud DevOps.', 'default.png', NULL, NULL, 420, 350, 4),
(46, 'FAC-ME-01', '9825223344', '1991-11-03', 'Junagadh, Gujarat', 'Mechanical Engineering faculty for Thermodynamics & Manufacturing.', 'default.png', NULL, NULL, 360, 280, 3),
(47, '266270307001', '9898111001', '2009-01-14', 'Porbandar', 'First-year Computer Engineering student.', 'default.png', NULL, NULL, 280, 240, 2),
(48, '266270306001', '9898111002', '2009-03-22', 'Porbandar', 'Civil Engineering fresher interested in structural design.', 'default.png', NULL, NULL, 210, 190, 2),
(49, '266270316001', '9898111003', '2009-05-09', 'Veraval', 'IT student learning Linux & Python.', 'default.png', NULL, NULL, 310, 275, 2),
(50, '266270319001', '9898111004', '2008-12-29', 'Porbandar', 'Mechanical fresher excited about CAD & robotics.', 'default.png', NULL, NULL, 165, 140, 1),
(51, '256270307021', '9898222001', '2008-06-11', 'Porbandar', 'Focused on Java OOP and problem solving.', 'default.png', NULL, NULL, 540, 410, 4),
(52, '256270306022', '9898222002', '2008-09-05', 'Jamnagar', 'Concrete testing & surveying enthusiast.', 'default.png', NULL, NULL, 390, 290, 3),
(53, '256270316023', '9898222003', '2008-02-17', 'Porbandar', 'Frontend dev enthusiast in IT dept.', 'default.png', NULL, NULL, 620, 480, 4),
(54, '256270316004', '9898333001', '2007-07-23', 'Rajkot', 'Building REST APIs and SQL apps.', 'default.png', NULL, NULL, 910, 620, 6),
(55, '256270319005', '9898333002', '2007-10-14', 'Porbandar', 'Studying thermodynamics & power cycles.', 'default.png', NULL, NULL, 730, 510, 5),
(56, '256270306006', '9898333003', '2007-04-30', 'Mangrol', 'Field surveying & leveling specialist.', 'default.png', NULL, NULL, 640, 420, 4),
(57, '246270316011', '9898444001', '2007-01-08', 'Porbandar', 'Ready for Sem 5 with strong SQL & API scores.', 'default.png', NULL, NULL, 1180, 740, 7),
(58, '246270319012', '9898444002', '2006-11-26', 'Junagadh', 'Consistent performer in Mechanical quizzes.', 'default.png', NULL, NULL, 960, 590, 6),
(59, '246270307059', '9898555001', '2006-03-19', 'Porbandar', 'Top 5 Computer Engineering coder, PHP & Python lead.', 'default.png', 'frame-cyber-purple', NULL, 1840, 1120, 10),
(60, '246270307060', '9898555002', '2006-08-04', 'Porbandar', 'Network security & Linux lab coordinator.', 'default.png', 'frame-cyber-purple', NULL, 1620, 980, 9),
(61, '246270316003', '9898555003', '2006-05-27', 'Veraval', 'Cloud computing & DevOps enthusiast.', 'default.png', NULL, NULL, 1490, 860, 8),
(62, '246270319004', '9898555004', '2006-02-13', 'Porbandar', 'CNC manufacturing & robotics project lead.', 'default.png', NULL, NULL, 1210, 730, 7),
(63, '226270307001', '9898666001', '2004-09-10', 'Ahmedabad', '2025 Batch Alumni — Software Engineer at TCS.', 'default.png', 'frame-cyber-purple', NULL, 2450, 1520, 13),
(64, '226270306002', '9898666002', '2004-12-03', 'Vadodara', '2025 Batch Alumni — Site Engineer at L&T.', 'default.png', 'frame-cyber-purple', NULL, 2120, 1280, 11),
(65, '236270307003', '9898666003', '2005-07-15', 'Surat', '2026 Batch Alumni — Full-Stack Developer.', 'default.png', 'frame-cyber-purple', NULL, 2680, 1710, 14),
(66, '236270316004', '9898666004', '2005-10-21', 'Rajkot', '2026 Batch Alumni — Cloud Analyst.', 'default.png', 'frame-cyber-purple', NULL, 2340, 1440, 12),
(67, '246270307091', '9898777001', '2006-09-18', 'Porbandar', 'Detained in Sem 3 due to attendance & score below 40%.', 'default.png', NULL, NULL, 290, 150, 2),
(68, '256270306092', '9898777002', '2007-05-02', 'Porbandar', 'Repeating Sem 2 — temporarily quiz-blocked pending faculty review.', 'default.png', NULL, NULL, 240, 120, 2);

-- --------------------------------------------------------

--
-- Table structure for table `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `label` varchar(200) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `last_seen` datetime DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `revoked_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_sessions`
--

INSERT INTO `user_sessions` (`id`, `user_id`, `token_hash`, `label`, `created_at`, `last_seen`, `expires_at`, `revoked_at`) VALUES
(42, 5, '679a3c3d3521d7b17a0818e8fceea71e3d98672571269cd87f98fec6507611e0', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 Edg/156.0.0.0 @ ::1', '2026-11-04 21:43:38', '2026-11-04 22:15:05', '2026-11-05 09:43:38', NULL),
(43, 2, '3797c860c7f13a38d33e09c75959ec6d67151306bbb06c4dc2f169f66cb22e46', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 @ ::1', '2026-11-04 21:51:57', '2026-11-04 22:15:16', '2026-11-05 09:51:57', NULL),
(45, 1, '2ed1389f81a804bc73bc57b8995fba47c239048c71f02614992dea19caf72d9e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 @ ::1', '2026-11-04 23:50:36', '2026-11-04 23:52:45', '2026-11-05 11:50:36', NULL),
(46, 5, '33e21809501c3385135e04cab385f0a47ccd7c6b2f6fdcb0b63cd51a23ae5162', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 Edg/156.0.0.0 @ ::1', '2026-11-04 23:52:07', '2026-11-04 23:52:55', '2026-11-05 11:52:07', NULL),
(47, 1, '566accc84e94411caa47a3aac9f2c87f8544f82d6f9e4ae62bacfe97779f8ecb', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0 @ ::1', '2026-12-10 15:25:00', '2026-12-10 16:07:10', '2026-12-11 03:25:00', NULL),
(49, 7, '3cf76bf89a7f151f216a4eb21d3ac43f84b76c96e48f8c52d600717ebb931fb6', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 @ ::1', '2026-12-10 15:41:50', '2026-12-10 16:12:31', '2026-12-11 03:41:50', NULL),
(50, 1, '49fcb2e38cd62adc4fff0b278fc693cebd025f1d5830bc8913f63d62c8fe7573', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0 @ ::1', '2026-12-10 19:17:38', '2026-12-10 19:56:08', '2026-12-11 07:17:38', NULL),
(51, 15, 'e557ebdbfc46025060f7c6c47e2c3b11c934eb6dafd58a180832a8ca45df9e3d', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 @ ::1', '2026-12-10 19:19:40', '2026-12-10 19:55:50', '2026-12-11 07:19:40', NULL),
(52, 7, 'b638c8d3a44bbb247e03304b71c21b950a623115b1224bbf9fedc3f5d07698a8', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 @ ::1', '2026-12-10 19:21:40', '2026-12-10 19:39:54', '2026-12-11 07:21:40', NULL),
(53, 1, '4eed2d68b72608ba655041a32d147c75223cfe82b3957a5995ae75f5b3a5f6da', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0 @ ::1', '2026-12-11 12:03:18', '2026-12-11 12:20:36', '2026-12-12 00:03:18', NULL),
(54, 15, '95b4c9da430db53b48888c3ae61dc6c9d9cb5b2d712f23b12adf038f25be1cd4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0 @ ::1', '2026-12-11 18:10:20', '2026-12-11 18:25:30', '2026-12-12 06:10:20', '2026-12-11 18:25:30'),
(55, 1, 'bc057fd3e09acdbe38962b8054be7db81c562b80d21c94441c93b2cbbe9de2ea', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0 @ ::1', '2026-12-11 18:26:25', '2026-12-11 19:03:24', '2026-12-12 06:26:25', NULL),
(56, 1, 'eb0a9299ebccbf5d4d894a4136e8f48227b0f4365ca29c23d7b8678a4e234b05', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0 @ ::1', '2026-12-12 10:46:48', '2026-12-12 12:08:14', '2026-12-12 22:46:48', NULL),
(57, 5, '732e0ce09ff413dda4529386e0ca6c858c1e77b8e6183875754c016795503f9a', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 @ ::1', '2026-12-12 11:35:28', '2026-12-12 12:08:26', '2026-12-12 23:35:28', NULL),
(58, 15, '490c1eddcefe648f479d72a3272a905e7ab436beb86a7ce97f9524002fcd0c38', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 @ ::1', '2026-12-12 11:44:52', '2026-12-12 12:08:28', '2026-12-12 23:44:52', NULL),
(59, 1, '465833aea5223b2b0adfececc47cb8f80d8855d7eb939ba2b6a61f7650fb4867', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0 @ ::1', '2026-12-14 17:31:33', '2026-12-14 18:12:08', '2026-12-15 05:31:33', NULL),
(60, 1, 'b76d12f35a89385465cfb1b8261e893163ddaa2d7e610e6d088c7e5c4eb6d2f1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 @ ::1', '2026-12-14 18:14:50', '2026-12-14 18:22:31', '2026-12-15 06:14:50', NULL),
(61, 3, '73c06e1061d62fa04ffdbebfa37172723b71434b75c5a3ac410a0196cddf81a7', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0 @ ::1', '2026-12-14 18:15:38', '2026-12-14 19:20:44', '2026-12-15 06:15:38', NULL),
(62, 7, 'bec848bae375ed11b0155c8b5380f33329c588fd19dfb9b2b26f19bc8b62b366', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 @ ::1', '2026-12-14 18:17:45', '2026-12-14 19:16:21', '2026-12-15 06:17:45', NULL),
(63, 1, '7bc42e8a6c530f77b65eaff9bc9d5673d417f8c09fa44d3281f0fdc06e9074fa', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0 @ ::1', '2026-12-23 15:06:29', '2026-12-23 15:09:39', '2026-12-24 03:06:29', NULL),
(64, 1, '5e4709ebe223d3c9e5de723bc2a68f5245f2d0c6fcd55fea2ebbaa6bebc2b287', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 @ ::1', '2026-12-25 14:13:18', '2026-12-25 14:45:10', '2026-12-26 02:13:18', NULL),
(65, 3, 'ace80ac60604c5258cc461895daeb303c8cdeed2556278ec0d1caae9e172d551', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0 @ ::1', '2026-12-25 14:26:24', '2026-12-25 15:16:53', '2026-12-26 02:26:24', NULL),
(66, 7, 'a81f6c63d61e8751e6bbda0052d97aad34d7bf31bc8365f7902e941791f92ae0', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 @ ::1', '2026-12-25 14:26:56', '2026-12-25 15:15:15', '2026-12-26 02:26:56', NULL),
(67, 42, '719ce55aed5b63d27c1bdf0b197386fc73b3ab1b1db3cee7304077f28b0eef9f', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 @ ::1', '2026-12-25 14:39:48', '2026-12-25 15:16:25', '2026-12-26 02:39:48', NULL),
(68, 1, '674b90b142d472b50edf08b65e1671a449e40d564d9350f0de5b9ea4c5f40703', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0 @ ::1', '2026-12-26 10:51:11', '2026-12-26 11:36:48', '2026-12-26 22:51:11', NULL),
(69, 1, '05c68ae82267aeb1fe11f8f554d89e5745fd5e4c0707d7f88732dac0f91e9552', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 @ ::1', '2026-12-26 18:09:28', '2026-12-26 22:52:28', '2026-12-27 06:09:28', NULL),
(70, 3, 'a9537fb8c367a20cc89b5049e41b339a0932cbff559a02f7bf8f37d543aee957', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0 @ ::1', '2026-12-26 18:10:12', '2026-12-26 22:52:28', '2026-12-27 06:10:12', NULL),
(71, 5, '6e370d7fcad892f85c966cfd197afa16aec8e2161e0e1fde76e9bb2559ce155d', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 @ ::1', '2026-12-26 18:13:38', '2026-12-26 21:49:28', '2026-12-27 06:13:38', NULL),
(72, 1, '0a83ca141265a66ac4b1c3c49cfffaa8a45c4c2f4ef10fa00e3c68e57317e2ae', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0 @ ::1', '2026-12-27 12:54:50', '2026-12-27 15:36:39', '2026-12-28 00:54:50', NULL),
(73, 3, 'c030e950096eed2a3e9df2531b899d1000f71857c585122eb3040ec7f186aa2e', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 @ ::1', '2026-12-27 13:20:39', '2026-12-27 15:36:09', '2026-12-28 01:20:39', NULL),
(74, 5, 'd025adcc1b4a7c4de8d33a7d3df8c153eb63220beec74f2873d1108634dbd044', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 @ ::1', '2026-12-27 13:25:11', '2026-12-27 15:36:38', '2026-12-28 01:25:11', NULL),
(75, 34, '316ee0ba49dec794e332d94fa7f9416c5ac885f67833b19ab3b52b4b797ef611', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0 @ ::1', '2026-12-27 13:44:10', '2026-12-27 15:19:48', '2026-12-28 01:44:10', NULL),
(76, 1, '03e9dfac872c97f455cd025ce6097c62bcbd40ec12b8c15df56fc29e4b175389', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0 @ 152.58.63.247', '2026-12-27 19:35:30', '2026-12-27 19:57:36', '2026-12-28 07:35:30', '2026-12-27 19:57:36'),
(77, 1, '65aaafa31d6bdf682f3b0c4b3c2aaae6ff63c605f092a378c70da1ac717113ef', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0 @ 152.58.63.247', '2026-12-27 20:12:47', '2026-12-27 20:15:27', '2026-12-28 08:12:47', '2026-12-27 20:15:27'),
(78, 1, 'c8087f2b1435e5f92c049679ae11a010a1810bcae76be1dc1a4801c913da86ca', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0 @ 152.58.63.247', '2026-12-27 20:21:35', '2026-12-27 20:26:56', '2026-12-28 08:21:35', '2026-12-27 20:26:56'),
(79, 1, '4d6daa0b9d6bbed47da794f2187abeb8681f11c51274d629c541e31a90af678d', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0 @ 152.58.63.247', '2026-12-27 20:44:08', '2026-12-27 20:44:09', '2026-12-28 08:44:08', NULL),
(80, 1, '71071b095b1e7ccdcd40b3f918d009a43fe69705483e12d23f78e5fe462e7dc2', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36 @ 152.59.16.13', '2026-12-27 21:06:20', '2026-12-27 21:07:07', '2026-12-28 09:06:20', '2026-12-27 21:07:07'),
(81, 1, 'cf560169187c1c08cc2050f4a05c8b3ff173b8736ad457eb415a5ff5b168f9c7', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/31.0 Chrome/148.0.0.0 Mobile Safari/537.36 @ 152.59.16.117', '2026-12-27 21:07:24', '2026-12-27 21:07:44', '2026-12-28 09:07:24', '2026-12-27 21:07:44'),
(82, 3, '2c8a857e1d43f2bd31bf20e698b0970ec5398320715e00a36493149bf55a59b3', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/31.0 Chrome/148.0.0.0 Mobile Safari/537.36 @ 152.59.16.117', '2026-12-27 21:08:29', '2026-12-27 21:08:52', '2026-12-28 09:08:29', '2026-12-27 21:08:52'),
(83, 5, '90337e69a75875914f09bdb6171aadea960b73e0850fff8836694f8ef462fa63', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/31.0 Chrome/148.0.0.0 Mobile Safari/537.36 @ 152.59.16.117', '2026-12-27 21:09:21', '2026-12-27 21:09:39', '2026-12-28 09:09:21', '2026-12-27 21:09:39'),
(84, 1, '49fb3bed5558251ff4fc03024ded3b1d8e4b43f45799dbc674f011b0a28c8473', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Mobile Safari/537.36 @ 152.58.61.192', '2026-12-27 21:18:15', '2026-12-27 21:19:10', '2026-12-28 09:18:15', NULL),
(85, 1, 'b37ad1bf26153972064c24592abd60b031660e159a577efcd863248fd7a0af61', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36 @ 152.59.17.57', '2026-12-28 09:59:51', '2026-12-28 10:00:46', '2026-12-28 21:59:51', '2026-12-28 10:00:46'),
(86, 5, '52bb086d5e414e616c5cf68ecbb16c2544c252737c56b76ad2c318ba13af61a5', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Mobile Safari/537.36 @ 152.59.33.141', '2026-12-28 10:08:08', '2026-12-28 10:13:27', '2026-12-28 22:08:08', NULL),
(87, 37, 'fbf809d959e53eb4c12325e243715f6c142c7a93bf4d46f1861260caa0310af4', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Mobile Safari/537.36 @ 152.59.33.46', '2026-12-28 10:12:31', '2026-12-28 10:12:57', '2026-12-28 22:12:31', NULL),
(88, 1, '57aa0ebedc3eb7639f7ccc8b4ad078cd9115fb00e465654d5d5bb8f47592e852', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 @ ::1', '2026-12-28 19:00:29', '2026-12-28 19:01:22', '2026-12-29 07:00:29', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `academic_sessions`
--
ALTER TABLE `academic_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_session_name_year` (`name`,`academic_year`);

--
-- Indexes for table `achievements`
--
ALTER TABLE `achievements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `achievement_key` (`achievement_key`);

--
-- Indexes for table `ai_chats`
--
ALTER TABLE `ai_chats`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `ai_daily_usage`
--
ALTER TABLE `ai_daily_usage`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_date` (`user_id`,`usage_date`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `answers`
--
ALTER TABLE `answers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `result_id` (`result_id`);

--
-- Indexes for table `audit_chain_head`
--
ALTER TABLE `audit_chain_head`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_entity` (`entity_type`,`entity_id`);

--
-- Indexes for table `auth_throttle`
--
ALTER TABLE `auth_throttle`
  ADD PRIMARY KEY (`bucket_key`),
  ADD KEY `ix_throttle_expiry` (`expires_at`);

--
-- Indexes for table `battles`
--
ALTER TABLE `battles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `quiz_id` (`quiz_id`),
  ADD KEY `challenger_id` (`challenger_id`),
  ADD KEY `opponent_id` (`opponent_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `battle_attempts`
--
ALTER TABLE `battle_attempts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_battle_user` (`battle_id`,`user_id`);

--
-- Indexes for table `bookmarked_questions`
--
ALTER TABLE `bookmarked_questions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_bookmarked_user_question` (`user_id`,`question_id`),
  ADD KEY `idx_bookmarked_user` (`user_id`),
  ADD KEY `idx_bookmarked_question` (`question_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_categories_college` (`college_id`);

--
-- Indexes for table `certificates`
--
ALTER TABLE `certificates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_code` (`certificate_code`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_type` (`type`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `label` (`label`);

--
-- Indexes for table `class_teachers`
--
ALTER TABLE `class_teachers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_class_teacher` (`college_id`,`department_id`,`class_id`),
  ADD KEY `idx_class_teacher_user` (`teacher_id`),
  ADD KEY `fk_ct_department` (`department_id`),
  ADD KEY `fk_ct_class` (`class_id`);

--
-- Indexes for table `colleges`
--
ALTER TABLE `colleges`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `data_exports`
--
ALTER TABLE `data_exports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `college_id` (`college_id`),
  ADD KEY `hod_user_id` (`hod_user_id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `learning_alerts`
--
ALTER TABLE `learning_alerts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_learning_alert` (`user_id`,`alert_day`),
  ADD KEY `reviewed_by` (`reviewed_by`);

--
-- Indexes for table `learning_doubts`
--
ALTER TABLE `learning_doubts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_doubt_teacher` (`teacher_id`,`state`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `question_id` (`question_id`);

--
-- Indexes for table `learning_reminders`
--
ALTER TABLE `learning_reminders`
  ADD PRIMARY KEY (`user_id`,`quiz_id`),
  ADD KEY `quiz_id` (`quiz_id`);

--
-- Indexes for table `learning_resources`
--
ALTER TABLE `learning_resources`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_resource_topic` (`category_id`,`active`),
  ADD KEY `teacher_id` (`teacher_id`);

--
-- Indexes for table `learning_settings`
--
ALTER TABLE `learning_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `live_answers`
--
ALTER TABLE `live_answers`
  ADD PRIMARY KEY (`room_id`,`user_id`,`question_index`);

--
-- Indexes for table `live_members`
--
ALTER TABLE `live_members`
  ADD PRIMARY KEY (`room_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `live_rooms`
--
ALTER TABLE `live_rooms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `join_code` (`join_code`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `quiz_id` (`quiz_id`);

--
-- Indexes for table `login_otps`
--
ALTER TABLE `login_otps`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_read` (`user_id`,`is_read`),
  ADD KEY `idx_user_created` (`user_id`,`created_at`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `email` (`email`);

--
-- Indexes for table `payment_requests`
--
ALTER TABLE `payment_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_payreq_user` (`user_id`),
  ADD KEY `idx_payreq_status` (`status`),
  ADD KEY `idx_payreq_created` (`created_at`);

--
-- Indexes for table `pending_registrations`
--
ALTER TABLE `pending_registrations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_email` (`email`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `practice_sessions`
--
ALTER TABLE `practice_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_practice_daily` (`user_id`,`practice_day`,`kind`),
  ADD KEY `ix_practice_progress` (`user_id`,`completed_at`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `privacy_requests`
--
ALTER TABLE `privacy_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `promotion_rules`
--
ALTER TABLE `promotion_rules`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `questions`
--
ALTER TABLE `questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `quiz_id` (`quiz_id`);

--
-- Indexes for table `quizzes`
--
ALTER TABLE `quizzes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `fk_quizzes_college` (`college_id`),
  ADD KEY `fk_quizzes_department` (`department_id`),
  ADD KEY `fk_quizzes_created_by` (`created_by`);

--
-- Indexes for table `quiz_attempts`
--
ALTER TABLE `quiz_attempts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_active_attempt` (`user_id`,`quiz_id`,`active_slot`),
  ADD UNIQUE KEY `uq_attempt_result` (`result_id`),
  ADD KEY `ix_attempt_deadline` (`status`,`deadline`),
  ADD KEY `fk_attempt_quiz` (`quiz_id`);

--
-- Indexes for table `quiz_attempt_screenshots`
--
ALTER TABLE `quiz_attempt_screenshots`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_qas_attempt` (`attempt_id`),
  ADD KEY `idx_qas_result` (`result_id`),
  ADD KEY `idx_qas_user_quiz` (`user_id`,`quiz_id`),
  ADD KEY `fk_qas_quiz` (`quiz_id`);

--
-- Indexes for table `quiz_exam_security_events`
--
ALTER TABLE `quiz_exam_security_events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_qc_exam_event_dedupe` (`attempt_id`,`dedupe_key`),
  ADD KEY `ix_qc_exam_event_quiz_time` (`quiz_id`,`created_at`),
  ADD KEY `ix_qc_exam_event_user_time` (`user_id`,`created_at`),
  ADD KEY `ix_qc_exam_event_attempt` (`attempt_id`,`state`),
  ADD KEY `fk_qc_exam_event_reviewer` (`reviewed_by`);

--
-- Indexes for table `quiz_result_reports`
--
ALTER TABLE `quiz_result_reports`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_qrr_result` (`result_id`);

--
-- Indexes for table `results`
--
ALTER TABLE `results`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `quiz_id` (`quiz_id`),
  ADD KEY `idx_user_email` (`user_email`),
  ADD KEY `idx_submit_source` (`submit_source`);

--
-- Indexes for table `result_reviews`
--
ALTER TABLE `result_reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_result_review` (`result_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `proposed_by` (`proposed_by`),
  ADD KEY `decided_by` (`decided_by`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`role_id`,`permission_id`),
  ADD KEY `permission_id` (`permission_id`);

--
-- Indexes for table `security_audit`
--
ALTER TABLE `security_audit`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `security_events`
--
ALTER TABLE `security_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_security_state` (`state`,`severity`,`created_at`);

--
-- Indexes for table `semesters`
--
ALTER TABLE `semesters`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `semester_progression_history`
--
ALTER TABLE `semester_progression_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sph_student` (`student_id`,`created_at`),
  ADD KEY `idx_sph_auto` (`student_id`,`from_semester_id`,`to_semester_id`,`promotion_type`,`is_reversed`),
  ADD KEY `fk_sph_from_sem` (`from_semester_id`),
  ADD KEY `fk_sph_to_sem` (`to_semester_id`),
  ADD KEY `fk_sph_changed_by` (`changed_by`),
  ADD KEY `fk_sph_approved_by` (`approved_by`);

--
-- Indexes for table `semester_transfer_history`
--
ALTER TABLE `semester_transfer_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sth_student` (`student_id`,`transferred_at`),
  ADD KEY `fk_sth_from_sem` (`from_semester_id`),
  ADD KEY `fk_sth_to_sem` (`to_semester_id`),
  ADD KEY `fk_sth_admin` (`transferred_by`);

--
-- Indexes for table `shop_items`
--
ALTER TABLE `shop_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `site_stats`
--
ALTER TABLE `site_stats`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `student_detention_requests`
--
ALTER TABLE `student_detention_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sdr_status` (`status`,`created_at`),
  ADD KEY `idx_sdr_student` (`student_id`),
  ADD KEY `fk_sdr_semester` (`semester_id`),
  ADD KEY `fk_sdr_teacher` (`recommended_by`),
  ADD KEY `fk_sdr_reviewer` (`reviewed_by`);

--
-- Indexes for table `student_semester_enrollments`
--
ALTER TABLE `student_semester_enrollments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sse_student_sess_sem` (`student_id`,`session_id`,`semester_id`),
  ADD KEY `idx_sse_sem_status` (`semester_id`,`status`),
  ADD KEY `idx_sse_student_status` (`student_id`,`status`),
  ADD KEY `fk_sse_session` (`session_id`),
  ADD KEY `fk_sse_enroller` (`enrolled_by`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `teacher_handovers`
--
ALTER TABLE `teacher_handovers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_handover_teacher` (`teacher_id`),
  ADD KEY `idx_handover_recipient` (`recipient_id`);

--
-- Indexes for table `teacher_subject_assignments`
--
ALTER TABLE `teacher_subject_assignments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tsa_teacher_sess_sem_sub` (`teacher_id`,`session_id`,`semester_id`,`subject_id`),
  ADD KEY `idx_tsa_sem_status` (`semester_id`,`status`),
  ADD KEY `idx_tsa_teacher_status` (`teacher_id`,`status`),
  ADD KEY `fk_tsa_session` (`session_id`),
  ADD KEY `fk_tsa_subject` (`subject_id`),
  ADD KEY `fk_tsa_assigner` (`assigned_by`),
  ADD KEY `fk_tsa_request` (`request_id`);

--
-- Indexes for table `teacher_subject_requests`
--
ALTER TABLE `teacher_subject_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tsr_teacher_status` (`teacher_id`,`status`),
  ADD KEY `idx_tsr_sem_sub_status` (`semester_id`,`subject_id`,`status`),
  ADD KEY `fk_tsr_session` (`session_id`),
  ADD KEY `fk_tsr_subject` (`subject_id`),
  ADD KEY `fk_tsr_reviewer` (`reviewed_by`);

--
-- Indexes for table `tournaments`
--
ALTER TABLE `tournaments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tournament_attempts`
--
ALTER TABLE `tournament_attempts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_match_user` (`match_id`,`user_id`);

--
-- Indexes for table `tournament_matches`
--
ALTER TABLE `tournament_matches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tournament_participants`
--
ALTER TABLE `tournament_participants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_tp` (`tournament_id`,`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `google_subject` (`google_subject`),
  ADD KEY `users_ibfk_role` (`role_id`),
  ADD KEY `users_ibfk_college` (`college_id`),
  ADD KEY `users_ibfk_department` (`department_id`);

--
-- Indexes for table `user_achievements`
--
ALTER TABLE `user_achievements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_achievement` (`user_id`,`achievement_id`),
  ADD KEY `achievement_id` (`achievement_id`);

--
-- Indexes for table `user_inventory`
--
ALTER TABLE `user_inventory`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_inventory_item` (`user_id`,`item_id`),
  ADD KEY `user_inventory_ibfk_2` (`item_id`);

--
-- Indexes for table `user_mastery`
--
ALTER TABLE `user_mastery`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_category_mastery` (`user_id`,`category_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `user_profiles`
--
ALTER TABLE `user_profiles`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `uq_enrollment_number` (`enrollment_number`);

--
-- Indexes for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token_hash` (`token_hash`),
  ADD KEY `ix_sessions_user` (`user_id`,`revoked_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `academic_sessions`
--
ALTER TABLE `academic_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `achievements`
--
ALTER TABLE `achievements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `ai_chats`
--
ALTER TABLE `ai_chats`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `ai_daily_usage`
--
ALTER TABLE `ai_daily_usage`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `answers`
--
ALTER TABLE `answers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=462;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=238;

--
-- AUTO_INCREMENT for table `battles`
--
ALTER TABLE `battles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `battle_attempts`
--
ALTER TABLE `battle_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `bookmarked_questions`
--
ALTER TABLE `bookmarked_questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `certificates`
--
ALTER TABLE `certificates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `class_teachers`
--
ALTER TABLE `class_teachers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `colleges`
--
ALTER TABLE `colleges`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `data_exports`
--
ALTER TABLE `data_exports`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `learning_alerts`
--
ALTER TABLE `learning_alerts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=137;

--
-- AUTO_INCREMENT for table `learning_doubts`
--
ALTER TABLE `learning_doubts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `learning_resources`
--
ALTER TABLE `learning_resources`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `live_rooms`
--
ALTER TABLE `live_rooms`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `login_otps`
--
ALTER TABLE `login_otps`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=105;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=159;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `payment_requests`
--
ALTER TABLE `payment_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `pending_registrations`
--
ALTER TABLE `pending_registrations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `practice_sessions`
--
ALTER TABLE `practice_sessions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `privacy_requests`
--
ALTER TABLE `privacy_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `questions`
--
ALTER TABLE `questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=191;

--
-- AUTO_INCREMENT for table `quizzes`
--
ALTER TABLE `quizzes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `quiz_attempts`
--
ALTER TABLE `quiz_attempts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=87;

--
-- AUTO_INCREMENT for table `quiz_attempt_screenshots`
--
ALTER TABLE `quiz_attempt_screenshots`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `quiz_exam_security_events`
--
ALTER TABLE `quiz_exam_security_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT for table `quiz_result_reports`
--
ALTER TABLE `quiz_result_reports`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=68;

--
-- AUTO_INCREMENT for table `results`
--
ALTER TABLE `results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=92;

--
-- AUTO_INCREMENT for table `result_reviews`
--
ALTER TABLE `result_reviews`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `security_audit`
--
ALTER TABLE `security_audit`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `security_events`
--
ALTER TABLE `security_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=56;

--
-- AUTO_INCREMENT for table `semesters`
--
ALTER TABLE `semesters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `semester_progression_history`
--
ALTER TABLE `semester_progression_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=83;

--
-- AUTO_INCREMENT for table `semester_transfer_history`
--
ALTER TABLE `semester_transfer_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `shop_items`
--
ALTER TABLE `shop_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `student_detention_requests`
--
ALTER TABLE `student_detention_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `student_semester_enrollments`
--
ALTER TABLE `student_semester_enrollments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=132;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `teacher_handovers`
--
ALTER TABLE `teacher_handovers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `teacher_subject_assignments`
--
ALTER TABLE `teacher_subject_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `teacher_subject_requests`
--
ALTER TABLE `teacher_subject_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `tournaments`
--
ALTER TABLE `tournaments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `tournament_attempts`
--
ALTER TABLE `tournament_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `tournament_matches`
--
ALTER TABLE `tournament_matches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `tournament_participants`
--
ALTER TABLE `tournament_participants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=69;

--
-- AUTO_INCREMENT for table `user_achievements`
--
ALTER TABLE `user_achievements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `user_inventory`
--
ALTER TABLE `user_inventory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `user_mastery`
--
ALTER TABLE `user_mastery`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=56;

--
-- AUTO_INCREMENT for table `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=89;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ai_chats`
--
ALTER TABLE `ai_chats`
  ADD CONSTRAINT `fk_ai_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `answers`
--
ALTER TABLE `answers`
  ADD CONSTRAINT `fk_answers_results` FOREIGN KEY (`result_id`) REFERENCES `results` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `fk_categories_college` FOREIGN KEY (`college_id`) REFERENCES `colleges` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `class_teachers`
--
ALTER TABLE `class_teachers`
  ADD CONSTRAINT `fk_ct_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`),
  ADD CONSTRAINT `fk_ct_college` FOREIGN KEY (`college_id`) REFERENCES `colleges` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ct_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ct_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `departments`
--
ALTER TABLE `departments`
  ADD CONSTRAINT `departments_ibfk_1` FOREIGN KEY (`college_id`) REFERENCES `colleges` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `departments_ibfk_2` FOREIGN KEY (`hod_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `learning_alerts`
--
ALTER TABLE `learning_alerts`
  ADD CONSTRAINT `learning_alerts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `learning_alerts_ibfk_2` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `learning_doubts`
--
ALTER TABLE `learning_doubts`
  ADD CONSTRAINT `learning_doubts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `learning_doubts_ibfk_2` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `learning_doubts_ibfk_3` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `learning_doubts_ibfk_4` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `learning_reminders`
--
ALTER TABLE `learning_reminders`
  ADD CONSTRAINT `learning_reminders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `learning_reminders_ibfk_2` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `learning_resources`
--
ALTER TABLE `learning_resources`
  ADD CONSTRAINT `learning_resources_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `learning_resources_ibfk_2` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `live_answers`
--
ALTER TABLE `live_answers`
  ADD CONSTRAINT `live_answers_ibfk_1` FOREIGN KEY (`room_id`,`user_id`) REFERENCES `live_members` (`room_id`, `user_id`) ON DELETE CASCADE;

--
-- Constraints for table `live_members`
--
ALTER TABLE `live_members`
  ADD CONSTRAINT `live_members_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `live_rooms` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `live_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `live_rooms`
--
ALTER TABLE `live_rooms`
  ADD CONSTRAINT `live_rooms_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `live_rooms_ibfk_2` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `login_otps`
--
ALTER TABLE `login_otps`
  ADD CONSTRAINT `fk_otps_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `practice_sessions`
--
ALTER TABLE `practice_sessions`
  ADD CONSTRAINT `practice_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `practice_sessions_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `privacy_requests`
--
ALTER TABLE `privacy_requests`
  ADD CONSTRAINT `privacy_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `questions`
--
ALTER TABLE `questions`
  ADD CONSTRAINT `fk_questions_quizzes` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quizzes`
--
ALTER TABLE `quizzes`
  ADD CONSTRAINT `fk_quizzes_categories` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_quizzes_college` FOREIGN KEY (`college_id`) REFERENCES `colleges` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_quizzes_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_quizzes_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `quiz_attempts`
--
ALTER TABLE `quiz_attempts`
  ADD CONSTRAINT `fk_attempt_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`),
  ADD CONSTRAINT `fk_attempt_result` FOREIGN KEY (`result_id`) REFERENCES `results` (`id`),
  ADD CONSTRAINT `fk_attempt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quiz_attempt_screenshots`
--
ALTER TABLE `quiz_attempt_screenshots`
  ADD CONSTRAINT `fk_qas_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_qas_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_qas_result` FOREIGN KEY (`result_id`) REFERENCES `results` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_qas_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quiz_exam_security_events`
--
ALTER TABLE `quiz_exam_security_events`
  ADD CONSTRAINT `fk_qc_exam_event_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_qc_exam_event_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_qc_exam_event_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_qc_exam_event_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quiz_result_reports`
--
ALTER TABLE `quiz_result_reports`
  ADD CONSTRAINT `fk_qrr_result` FOREIGN KEY (`result_id`) REFERENCES `results` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `results`
--
ALTER TABLE `results`
  ADD CONSTRAINT `fk_results_quizzes` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_results_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `result_reviews`
--
ALTER TABLE `result_reviews`
  ADD CONSTRAINT `result_reviews_ibfk_1` FOREIGN KEY (`result_id`) REFERENCES `results` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `result_reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `result_reviews_ibfk_3` FOREIGN KEY (`proposed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `result_reviews_ibfk_4` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `semester_progression_history`
--
ALTER TABLE `semester_progression_history`
  ADD CONSTRAINT `fk_sph_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sph_changed_by` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sph_from_sem` FOREIGN KEY (`from_semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sph_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sph_to_sem` FOREIGN KEY (`to_semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `semester_transfer_history`
--
ALTER TABLE `semester_transfer_history`
  ADD CONSTRAINT `fk_sth_admin` FOREIGN KEY (`transferred_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sth_from_sem` FOREIGN KEY (`from_semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sth_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sth_to_sem` FOREIGN KEY (`to_semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_detention_requests`
--
ALTER TABLE `student_detention_requests`
  ADD CONSTRAINT `fk_sdr_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sdr_semester` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sdr_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sdr_teacher` FOREIGN KEY (`recommended_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_semester_enrollments`
--
ALTER TABLE `student_semester_enrollments`
  ADD CONSTRAINT `fk_sse_enroller` FOREIGN KEY (`enrolled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sse_semester` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sse_session` FOREIGN KEY (`session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sse_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `teacher_subject_assignments`
--
ALTER TABLE `teacher_subject_assignments`
  ADD CONSTRAINT `fk_tsa_assigner` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_tsa_request` FOREIGN KEY (`request_id`) REFERENCES `teacher_subject_requests` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_tsa_semester` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tsa_session` FOREIGN KEY (`session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tsa_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tsa_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `teacher_subject_requests`
--
ALTER TABLE `teacher_subject_requests`
  ADD CONSTRAINT `fk_tsr_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_tsr_semester` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tsr_session` FOREIGN KEY (`session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tsr_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tsr_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_college` FOREIGN KEY (`college_id`) REFERENCES `colleges` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `users_ibfk_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `users_ibfk_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `user_achievements`
--
ALTER TABLE `user_achievements`
  ADD CONSTRAINT `user_achievements_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_achievements_ibfk_2` FOREIGN KEY (`achievement_id`) REFERENCES `achievements` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_inventory`
--
ALTER TABLE `user_inventory`
  ADD CONSTRAINT `user_inventory_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_inventory_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `shop_items` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_mastery`
--
ALTER TABLE `user_mastery`
  ADD CONSTRAINT `user_mastery_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_mastery_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_profiles`
--
ALTER TABLE `user_profiles`
  ADD CONSTRAINT `fk_profiles_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD CONSTRAINT `user_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
