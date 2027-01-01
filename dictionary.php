<?php
// QuizLah - Educational Term of the Day
// Member 4

$terms = [
    "algorithm", 
    "database", 
    "network", 
    "encryption",
    "programming", 
    "cybersecurity", 
    "computer", 
    "software",
    "hardware", 
    "internet", 
    "information", 
    "technology",
    "security", 
    "digital", 
    "system"
];

$dayNumber = (int) date("z");
$word = $terms[$dayNumber % count($terms)];

$definition = "Definition is not available.";
$partOfSpeech = "Educational Term";
$phonetic = "Pronunciation not available.";
$error = "";

$apiUrl = "https://api.dictionaryapi.dev/api/v2/entries/en/" . urlencode($word);
$response = @file_get_contents($apiUrl);

if ($response !== false) {
    $data = json_decode($response, true);

    if (isset($data[0])) {
        if (!empty($data[0]["phonetic"])) {
            $phonetic = $data[0]["phonetic"];
        } elseif (!empty($data[0]["phonetics"])) {
            foreach ($data[0]["phonetics"] as $phonetics) {
                if (!empty($phonetics["text"])) {
                    $phonetic = $phonetics["text"];
                    break;
                }
            }
        }

        if (!empty($data[0]["meanings"][0]["partOfSpeech"])) {
            $partOfSpeech = $data[0]["meanings"][0]["partOfSpeech"];
        }

        if (!empty($data[0]["meanings"][0]["definitions"][0]["definition"])) {
            $definition = $data[0]["meanings"][0]["definitions"][0]["definition"];
        }
    } else {
        $error = "Today's term definition could not be found.";
    }
} else {
    $error = "Unable to connect to the Dictionary API. Please check your internet connection.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Term of the Day | QuizLah</title>

<style>
* {
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    margin: 0;
    min-height: 100vh;
    font-family: Arial, Helvetica, sans-serif;
    color: #123B75;
    background:
        radial-gradient(circle at 10% 15%, #D1F2D7 0, transparent 190px),
        radial-gradient(circle at 95% 25%, #D5EEFF 0, transparent 220px),
        #E8F8DC;
}

/* Hero Section */
.hero {
    text-align: center;
    padding: 25px 15px 20px;
}

.small-title {
    display: inline-block;
    background: #FFD66B;
    color: #0D326B;
    padding: 7px 20px;
    border-radius: 20px;
    font-size: 15px;
    font-weight: bold;
    margin-bottom: 10px;
}

.hero h1 {
    font-size: clamp(28px, 3.5vw, 42px);
    color: #0D326B;
    margin: 0;
}

.hero p {
    font-size: 16px;
    margin-top: 10px;
    color: #315B91;
}

/* Main Card */
.main-card {
    width: 88%;
    max-width: 850px;
    margin: 0 auto 25px;
    padding: 25px;
    background: white;
    border: 2px solid #C9E3FF;
    border-radius: 20px;
    box-shadow: 0 8px 20px rgba(23,70,130,0.10);
}

.date-pill {
    width: fit-content;
    max-width: 100%;
    margin: 0 auto 18px;
    padding: 10px 20px;
    border-radius: 30px;
    background: #E1F0FF;
    color: #0D47A1;
    font-size: 15px;
    font-weight: bold;
    text-align: center;
}

/* Term Box */
.term-box {
    background: #FFF4D9;
    border: 1px solid #FFE3A0;
    border-radius: 18px;
    padding: 20px;
    text-align: center;
    margin-bottom: 18px;
}

.term-box h2 {
    font-size: clamp(28px, 3.5vw, 38px);
    color: #0D326B;
    margin: 0 0 10px;
    text-transform: capitalize;
}

.pronunciation {
    color: #315B91;
    font-size: 15px;
    font-style: italic;
}

/* Information Cards */
.info-row {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 15px;
    margin-bottom: 18px;
}

.info-card {
    background: #E5F2FF;
    border: 1px solid #C9E3FF;
    border-radius: 16px;
    padding: 18px;
}

.info-card h3 {
    margin: 0 0 10px;
    color: #0D47A1;
    font-size: 18px;
}

.info-card p {
    margin: 0;
    font-size: 15px;
    line-height: 1.5;
    color: #123B75;
}

.part-badge {
    display: inline-block;
    background: #C6E1FF;
    color: #0D326B;
    padding: 7px 16px;
    border-radius: 20px;
    font-weight: bold;
}

/* Back Button */
.back-area {
    text-align: center;
    margin-top: 20px;
}

.back-button {
    display: inline-block;
    background: #0D47A1;
    color: white;
    padding: 12px 25px;
    text-decoration: none;
    border-radius: 30px;
    font-size: 15px;
    font-weight: bold;
    transition: 0.25s;
    box-shadow: 0 4px 10px rgba(13,71,161,0.15);
}

.back-button:hover {
    background: #1565C0;
    transform: translateY(-2px);
}

/* Learning Banner */
.fun-fact {
    width: fit-content;
    max-width: 90%;
    margin: 0 auto 20px;
    background: #FFF0C2;
    border: 2px solid #FFD66B;
    border-radius: 18px;
    padding: 15px 25px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px;
}

.fun-fact .icon {
    font-size: 26px;
}

.fun-fact h3 {
    margin: 0 0 6px;
    color: #0D326B;
    font-size: 16px;
}

.fun-fact p {
    margin: 0;
    font-size: 14px;
    line-height: 1.5;
}

@media (max-width: 650px) {
    .fun-fact {
        width: 90%;
        flex-wrap: wrap;
        text-align:center;
        padding: 15px;
    }
}

/* Error Message */
.error-message {
    text-align: center;
    color: #B3261E;
    margin-top: 15px;
}

/* Footer */
footer {
    text-align: center;
    color: #315B91;
    padding: 12px;
    font-size: 13px;
    line-height: 1.7;
}

/* Laptop and Desktop */
@media (min-width: 1000px) {
    .main-card {
        width: 75%;
    }
}

/* Tablet and Mobile */
@media (max-width: 650px) {
    .hero {
        padding: 25px 12px 18px;
    }

    .main-card {
        width: 92%;
        padding: 18px;
    }

    .info-row {
        grid-template-columns: 1fr;
    }

    .fun-fact {
        width: 92%;
        flex-direction: column;
        text-align: center;
    }

    .date-pill {
        font-size: 13px;
    }
}
</style>
</head>

<body>

<!-- Hero Section -->
<section class="hero">

    <div class="small-title">
        ✨ Educational
    </div>

    <h1>Term of the Day</h1>

    <p>Learn something new, every day!</p>

</section>

<!-- Main Dictionary Card -->
<main class="main-card">

    <div class="date-pill">
        📅 <?php echo date("l, d F Y"); ?>
    </div>

    <!-- Word -->
    <section class="term-box">

        <h2>
            <?php echo htmlspecialchars($word); ?>
        </h2>

        <div class="pronunciation">
            🔊 <?php echo htmlspecialchars($phonetic); ?>
        </div>

    </section>

    <!-- Word Information -->
    <div class="info-row">

        <section class="info-card">

            <h3>🏷️ Part of Speech</h3>

            <p>
                <span class="part-badge">
                    <?php echo htmlspecialchars(ucfirst($partOfSpeech)); ?>
                </span>
            </p>

        </section>

        <section class="info-card">

            <h3>📘 Definition</h3>

            <p>
                <?php echo htmlspecialchars($definition); ?>
            </p>

        </section>

    </div>

    <?php if ($error !== ""): ?>

        <p class="error-message">
            <?php echo htmlspecialchars($error); ?>
        </p>

    <?php endif; ?>

    <!-- Back Button -->
    <div class="back-area">

        <a href="../index.php" class="back-button">
            ← Back to Home
        </a>

    </div>

</main>

<!-- Learning Banner -->
<section class="fun-fact">

    <div class="icon">💡</div>

    <div>
        <h3>Keep Learning!</h3>

        <p>
            Discover a new educational term every day
            and grow your knowledge with QuizLah.
        </p>
    </div>

    <div class="icon">💻</div>

</section>

<!-- Footer -->
<footer>

    Keep learning, keep growing! 💙
    <br>
    Powered by Free Dictionary API | QuizLah

</footer>

</body>
</html>
