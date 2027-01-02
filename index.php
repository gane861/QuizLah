<?php
declare(strict_types=1);

// index.php: the QuizLah homepage. Does not use the database.

$page_title = 'Free quiz practice for students';

// Sample question. Later this can come from the database.
$options = [
    'A' => '<link>',
    'B' => '<a>',
    'C' => '<href>',
    'D' => '<button>',
];

$correct_option = 'B';

// The form below sends the answer back to this page in the URL (?answer=B).
$submitted = isset($_GET['check']);
$answer = $_GET['answer'] ?? '';

// Only accept A, B, C or D. Anything else counts as no answer.
if (!in_array($answer, array_keys($options), true)) {
    $answer = '';
}

include __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container">
        <div class="row align-items-center gy-5">

            <div class="col-lg-6">
                <h1>Test yourself before the exam does.</h1>

                <p class="hero-text">
                    QuizLah is a free place for university students to practise.
                    Take quizzes by subject, see your score straight away,
                    and know which topics to revise.
                </p>

                <?php if (page_ready('quizzes.php')): ?>
                    <a class="btn btn-light btn-lg" href="quizzes.php">
                        Choose a quiz
                    </a>
                <?php endif; ?>
            </div>

            <div class="col-lg-6 col-xl-5 offset-xl-1">

                <form class="question" id="try" method="get" action="#try">

                    <div class="question-top">
                        <span>Sample question: Web Development</span>
                        <span class="badge text-bg-secondary">Easy</span>
                    </div>

                    <fieldset>
                        <legend>
                            Which HTML tag is used to create a link to another page?
                        </legend>

                        <?php foreach ($options as $letter => $text): ?>
                            <label class="option">

                                <input type="radio"
                                       name="answer"
                                       value="<?= $letter ?>"
                                       required
                                       <?= $answer === $letter ? 'checked' : '' ?>>

                                <b><?= $letter ?></b>

                                <code><?= htmlspecialchars($text) ?></code>

                            </label>
                        <?php endforeach; ?>

                    </fieldset>

                    <button class="btn btn-primary w-100"
                            type="submit"
                            name="check"
                            value="1">
                        Check answer
                    </button>

                    <?php if ($submitted && $answer === ''): ?>

                        <p class="result" role="status">
                            Choose an answer first.
                        </p>

                    <?php elseif ($submitted && $answer === $correct_option): ?>

                        <p class="result correct" role="status">
                            <strong>Correct.</strong>
                            The <code>&lt;a&gt;</code> tag creates a link,
                            and the address goes in <code>href</code>.
                        </p>

                    <?php elseif ($submitted): ?>

                        <p class="result wrong" role="status">
                            <strong>Wrong.</strong>
                            The answer is B. <code>&lt;a&gt;</code> creates a link,
                            and the address goes in <code>href</code>.
                        </p>

                    <?php endif; ?>

                </form>

            </div>
        </div>
    </div>
</section>


<!-- FEATURES SECTION -->

<section class="container features">

    <div class="row gy-5">

        <div class="col-lg-5">

            <h2>Quizzes by subject and level</h2>

            <p>
                Start easy and move up when you feel ready.
                Every question is multiple choice, and your score
                appears as soon as you submit.
            </p>

            <ul class="levels">

                <li>
                    <span class="badge text-bg-secondary">Easy</span>
                    Basic terms and concepts
                </li>

                <li>
                    <span class="badge text-bg-secondary">Medium</span>
                    Concepts applied to examples
                </li>

                <li>
                    <span class="badge text-bg-secondary">Hard</span>
                    Several concepts combined
                </li>

            </ul>

        </div>


        <div class="col-lg-6 offset-lg-1">

            <!-- STUDY MATERIALS -->

            <div class="feature-small">

                <h3>Study materials</h3>

                <p>
                    Read short notes by topic, or submit your own.
                    An admin reviews each note before everyone can see it.
                </p>

                <?php if (page_ready('materials.php')): ?>

                    <a href="materials.php">
                        Open study materials
                    </a>

                <?php else: ?>

                    <span class="soon">Coming soon</span>

                <?php endif; ?>

            </div>


            <!-- MY TARGETS -->

            <div class="feature-small">

                <h3>My targets</h3>

                <p>
                    Set the score you want and a date to reach it,
                    then compare it with your quiz results.
                </p>

                <?php if (page_ready('targets.php')): ?>

                    <a href="targets.php">
                        Open my targets
                    </a>

                <?php else: ?>

                    <span class="soon">Coming soon</span>

                <?php endif; ?>

            </div>


            <!-- TERM OF THE DAY -->

            <div class="feature-small">

                <h3>✨ Term of the Day</h3>

                <p>
                    Discover a new educational word every day.
                    Learn its meaning, pronunciation and part of speech.
                </p>

                <?php if (page_ready('dictionary.php')): ?>

                    <a href="/QuizLah/dictionary.php">
                        Explore today's term
                    </a>

                <?php else: ?>

                    <span class="soon">Coming soon</span>

                <?php endif; ?>

            </div>

        </div>

    </div>

</section>


<!-- SDG SECTION -->

<section class="sdg">

    <div class="container">

        <h2>Why we built QuizLah</h2>

        <p>
            Practice questions often get lost in WhatsApp chats,
            and not every student can afford tuition or premium apps.
            QuizLah keeps practice and notes in one place, free of charge.
        </p>

        <p>
            This supports
            <a href="https://sdgs.un.org/goals/goal4">
                SDG 4: Quality Education
            </a>,
            the United Nations goal of inclusive and equitable
            quality education for all.
        </p>

    </div>

</section>


<?php include __DIR__ . '/includes/footer.php'; ?>
