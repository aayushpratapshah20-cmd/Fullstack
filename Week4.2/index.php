<?php
require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/helpers.php';

$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$filter = isset($_GET['filter']) && is_string($_GET['filter']) ? trim($_GET['filter']) : '';
if (!in_array($filter, ['', 'Beginner', 'Intermediate', 'Advanced'], true)) {
    $filter = '';
}
$requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$page = $requestedPage === false ? 1 : max(1, $requestedPage);
$perPage = 10;
$where = [];
$params = [];
if ($search !== '') {
    $where[] = 'CourseTitle LIKE :search';
    $params['search'] = '%' . $search . '%';
}
if ($filter !== '') {
    $where[] = 'CourseLevel = :level';
    $params['level'] = $filter;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$countQuery = $pdo->prepare('SELECT COUNT(*) FROM Courses' . $whereSql);
$countQuery->execute($params);
$totalRecords = (int) $countQuery->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecords / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$courseQuery = $pdo->prepare(
    'SELECT CourseID, CourseTitle, CourseDescription, CourseImage, ImageAlt,
            CategoryName, CourseLevel, DurationWeeks, CourseLink
     FROM Courses' . $whereSql . ' ORDER BY CourseID DESC LIMIT :limit OFFSET :offset'
);
foreach ($params as $key => $value) {
    $courseQuery->bindValue(':' . $key, $value, PDO::PARAM_STR);
}
$courseQuery->bindValue(':limit', $perPage, PDO::PARAM_INT);
$courseQuery->bindValue(':offset', $offset, PDO::PARAM_INT);
$courseQuery->execute();
$courses = $courseQuery->fetchAll();

$beginnerQuery = $pdo->prepare(
    'SELECT CourseID, CourseTitle, CourseDescription, CourseImage, ImageAlt,
            CategoryName, CourseLevel, DurationWeeks, CourseLink
     FROM Courses WHERE CourseLevel = ? ORDER BY CourseID DESC'
);
$beginnerQuery->execute(['Beginner']);
$beginnerCourses = $beginnerQuery->fetchAll();

$summaryQuery = $pdo->prepare(
    'SELECT CourseTitle, DurationWeeks FROM Courses ORDER BY CourseTitle'
);
$summaryQuery->execute();
$courseSummaries = $summaryQuery->fetchAll();

$statsQuery = $pdo->prepare(
    'SELECT COUNT(*) AS CourseCount, COALESCE(SUM(DurationWeeks), 0) AS TotalWeeks
     FROM Courses'
);
$statsQuery->execute();
$courseStats = $statsQuery->fetch();
$courseCount = (int) $courseStats['CourseCount'];
$totalWeeks = (int) $courseStats['TotalWeeks'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="EduSphere is a student learning hub with courses, study resources and multimedia lessons.">
  <title>EduSphere | Student Learning Hub</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="site-header" id="home">
    <div class="container header-inner">
      <a class="brand" href="#home" aria-label="EduSphere home">
        <span class="brand-mark">E</span>
        <span>Edu<span class="brand-accent">Sphere</span><small>STUDENT LEARNING HUB</small></span>
      </a>
      <nav class="main-nav" aria-label="Main navigation">
        <a class="active" href="#home">Home</a>
        <a href="#courses">Courses</a>
        <a href="#resources">Resources</a>
        <a href="#media">Media</a>
        <a href="#about">About</a>
      </nav>
      <a class="header-cta" href="add.php">Add course <span>↗</span></a>
    </div>
  </header>

  <main>
    <section class="hero">
      <div class="container hero-grid">
        <div class="hero-copy">
          <p class="eyebrow"><span class="eyebrow-dot"></span> YOUR LEARNING JOURNEY STARTS HERE</p>
          <h1>Learn today.<br><span>Build tomorrow.</span></h1>
          <p class="hero-description">A space for curious minds to explore new skills, find study materials and grow with confidence — one lesson at a time.</p>
          <div class="hero-actions">
            <a class="button button-primary" href="#courses">Explore courses <span>→</span></a>
            <a class="text-link" href="#resources">Browse study resources</a>
          </div>
          <div class="hero-proof">
            <div class="avatar-stack" aria-hidden="true"><span>A</span><span>S</span><span>R</span><span>+</span></div>
            <p><strong>Keep learning, keep growing.</strong><br><small>Resources for every step of your journey</small></p>
          </div>
        </div>
        <figure class="hero-figure">
          <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=1100&q=85" alt="Students collaborating around a laptop during a study session">
          <figcaption><span class="caption-icon">✦</span> Learn together. Achieve more.</figcaption>
          <div class="floating-note"><span class="note-icon">✎</span><span><strong>Make progress</strong><small>Every day counts</small></span></div>
        </figure>
      </div>
    </section>

    <section class="stats-strip" aria-label="Platform highlights">
      <div class="container stats-grid">
        <div><strong><?= str_pad((string) $courseCount, 2, '0', STR_PAD_LEFT) ?></strong><span>Courses</span></div>
        <div><strong>20+</strong><span>Study resources</span></div>
        <div><strong>24/7</strong><span>Learn at your pace</span></div>
        <div><strong>100%</strong><span>Curiosity encouraged</span></div>
      </div>
    </section>

    <div class="container page-layout">
      <div class="main-column">
        <section class="section-block" id="courses">
          <div class="section-heading">
            <div><p class="eyebrow">CHOOSE YOUR PATH</p><h2>Explore popular courses</h2></div>
            <a class="view-link" href="add.php">Add a course <span>→</span></a>
          </div>
          <form class="course-search" method="get" action="index.php#courses">
            <div><label for="course-search">Search courses</label><input type="search" id="course-search" name="q" placeholder="Course title" value="<?= h($search) ?>"></div>
            <div><label for="course-level">Level</label><select id="course-level" name="filter">
              <option value="">All levels</option>
              <?php foreach (['Beginner', 'Intermediate', 'Advanced'] as $level): ?>
                <option value="<?= h($level) ?>"<?= $filter === $level ? ' selected' : '' ?>><?= h($level) ?></option>
              <?php endforeach; ?>
            </select></div>
            <button class="button button-primary" type="submit">Search</button>
            <a class="text-link" href="index.php#courses">Reset</a>
          </form>
          <p class="course-result-count"><?= $totalRecords ?> courses found</p>
          <div class="course-grid">
            <?php if (!$courses): ?>
              <p class="empty-state">No records found.</p>
            <?php endif; ?>
            <?php foreach ($courses as $course): ?>
              <?php $imageUrl = course_image_source($course['CourseImage']); ?>
              <article class="course-card">
                <?php if ($imageUrl !== null): ?>
                  <img src="<?= h($imageUrl) ?>" alt="<?= h($course['ImageAlt']) ?>">
                <?php else: ?>
                  <div class="course-image-placeholder" aria-hidden="true"><span>Learn something new</span></div>
                <?php endif; ?>
                <div class="course-content">
                  <span class="tag <?= h(course_tag_class($course['CategoryName'])) ?>"><?= h(strtoupper($course['CategoryName'])) ?></span>
                  <h3><?= h($course['CourseTitle']) ?></h3>
                  <p><?= h($course['CourseDescription']) ?></p>
                  <p class="course-meta"><?= h($course['CourseLevel']) ?> · <?= (int) $course['DurationWeeks'] ?> weeks</p>
                  <a href="<?= h($course['CourseLink']) ?>" target="_blank" rel="noopener">Start learning <span>↗</span></a>
                  <div class="course-actions">
                    <a href="edit.php?id=<?= (int) $course['CourseID'] ?>">Edit</a>
                    <a href="delete.php?id=<?= (int) $course['CourseID'] ?>">Delete</a>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
          <?php if ($totalPages > 1): ?>
            <nav class="course-pagination" aria-label="Course pages">
              <span>Page <?= $page ?> of <?= $totalPages ?></span>
              <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php $url = 'index.php?' . http_build_query(['q' => $search, 'filter' => $filter, 'page' => $i]) . '#courses'; ?>
                <a href="<?= h($url) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
              <?php endfor; ?>
            </nav>
          <?php endif; ?>
        </section>

        <section class="section-block function-section">
          <div class="section-heading">
            <div><p class="eyebrow">PERSONALISED LEARNING</p><h2>Beginner courses</h2></div>
            <span class="small-muted">Filtered from the Courses table</span>
          </div>
          <div class="course-grid">
            <?php if (!$beginnerCourses): ?>
              <p class="empty-state">No beginner courses found.</p>
            <?php endif; ?>
            <?php foreach ($beginnerCourses as $course): ?>
              <?php $imageUrl = course_image_source($course['CourseImage']); ?>
              <article class="course-card">
                <?php if ($imageUrl !== null): ?>
                  <img src="<?= h($imageUrl) ?>" alt="<?= h($course['ImageAlt']) ?>">
                <?php else: ?>
                  <div class="course-image-placeholder" aria-hidden="true"><span>Learn something new</span></div>
                <?php endif; ?>
                <div class="course-content">
                  <span class="tag <?= h(course_tag_class($course['CategoryName'])) ?>">BEGINNER</span>
                  <h3><?= h($course['CourseTitle']) ?></h3>
                  <p><?= h($course['CourseDescription']) ?></p>
                  <a href="<?= h($course['CourseLink']) ?>" target="_blank" rel="noopener">Start learning <span>↗</span></a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </section>

        <section class="section-block glance-section">
          <div class="section-heading">
            <div><p class="eyebrow">COURSE OVERVIEW</p><h2>Course at a glance</h2></div>
            <span class="small-muted">Read from the Courses table</span>
          </div>
          <ul class="course-summary-list">
            <?php foreach ($courseSummaries as $summary): ?>
              <li><?= h($summary['CourseTitle']) ?> (<?= (int) $summary['DurationWeeks'] ?> weeks)</li>
            <?php endforeach; ?>
          </ul>
          <p class="total-study-time">Total study time: <strong><?= $totalWeeks ?> weeks</strong> <span class="small-muted">Calculated from the Courses table</span></p>
        </section>

        <section class="section-block resources-section" id="resources">
          <div class="section-heading">
            <div><p class="eyebrow">YOUR STUDY TOOLKIT</p><h2>Useful learning resources</h2></div>
            <span class="small-muted">Hand-picked places to begin</span>
          </div>
          <div class="resource-list">
            <article class="resource-item"><span class="resource-icon icon-blue">▤</span><div><h3>HTML &amp; CSS Study Notes</h3><p>Learn page structure, styling, layouts and responsive design.</p><small>WEB DESIGN · BEGINNER</small></div><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener" aria-label="Open HTML documentation">↗</a></article>
            <article class="resource-item"><span class="resource-icon icon-purple">⌘</span><div><h3>Python Documentation</h3><p>Explore syntax, data types, functions and practical examples.</p><small>PROGRAMMING · BEGINNER</small></div><a href="https://docs.python.org/3/" target="_blank" rel="noopener" aria-label="Open Python documentation">↗</a></article>
            <article class="resource-item"><span class="resource-icon icon-orange">▦</span><div><h3>SQL Practice and Tutorials</h3><p>Study database concepts and practise writing SQL statements.</p><small>DATABASE · BEGINNER</small></div><a href="https://sqlbolt.com/" target="_blank" rel="noopener" aria-label="Open SQL lessons">↗</a></article>
          </div>
        </section>

        <section class="section-block media-section" id="media">
          <div class="section-heading"><div><p class="eyebrow">LEARN IN DIFFERENT WAYS</p><h2>Learning media</h2></div></div>
          <div class="media-grid">
            <article class="media-card">
              <div class="media-title"><span class="media-symbol">▶</span><div><h3>Video lesson</h3><p>A short sample video with playback controls</p></div></div>
              <video controls preload="metadata" poster="https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=900&q=80">
                <source src="https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4" type="video/mp4">
                Your browser does not support HTML5 video.
              </video>
              <p class="media-footnote">Sample HTML5 video — replace with your own lesson recording.</p>
            </article>
            <article class="media-card audio-card">
              <div class="media-title"><span class="media-symbol audio-symbol">♫</span><div><h3>Audio learning</h3><p>Listen to a sample audio clip</p></div></div>
              <div class="audio-art"><span>♫</span><div><strong>Study break</strong><small>Audio sample</small></div></div>
              <audio controls preload="metadata">
                <source src="https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3" type="audio/mpeg">
                Your browser does not support HTML5 audio.
              </audio>
              <p class="media-footnote">Use audio lessons or recorded explanations here.</p>
            </article>
          </div>
        </section>
      </div>

      <aside class="sidebar">
        <section class="side-card welcome-card">
          <span class="side-kicker">A NOTE FOR YOU</span>
          <div class="welcome-icon">✦</div>
          <h2>Small steps lead to big results.</h2>
          <p>Set a goal, stay consistent and celebrate every new thing you learn.</p>
          <a href="#about">Our learning philosophy <span>→</span></a>
        </section>
        <section class="side-card announcement-card">
          <div class="side-heading"><h2>Announcements</h2><span class="live-dot"></span></div>
          <article class="announcement"><small>WORKSHOP UPDATE</small><h3>Build your first responsive webpage</h3><p>Practise semantic HTML, Flexbox, Grid and media queries in this week's workshop.</p></article>
          <article class="announcement"><small>STUDY REMINDER</small><h3>Make time for revision</h3><p>Review your notes regularly and try a small coding exercise each day.</p></article>
        </section>
        <section class="side-card tips-card">
          <div class="side-heading"><h2>Quick study tips</h2><span>✧</span></div>
          <ul><li><span>01</span> Break large topics into small tasks.</li><li><span>02</span> Practise by writing code yourself.</li><li><span>03</span> Take short breaks between sessions.</li><li><span>04</span> Explain new ideas in your own words.</li></ul>
        </section>
        <figure class="quote-card">
          <img src="https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&w=700&q=80" alt="Open books arranged on a library table">
          <figcaption><strong>“The beautiful thing about learning is that nobody can take it away from you.”</strong><span>— B.B. King</span></figcaption>
        </figure>
      </aside>
    </div>

    <section class="about-band" id="about">
      <div class="container about-inner">
        <div><p class="eyebrow">ABOUT EDUSPHERE</p><h2>A little more knowledge.<br>A lot more possibility.</h2></div>
        <p>EduSphere is a student-focused learning resource platform concept created to make academic materials easier to discover. Explore topics, practise skills and take ownership of your learning journey.</p>
        <a class="button button-light" href="#home">Back to top ↑</a>
      </div>
    </section>
  </main>

  <footer class="site-footer" id="contact">
    <div class="container footer-main">
      <div class="footer-brand"><a class="brand brand-light" href="#home"><span class="brand-mark">E</span><span>Edu<span class="brand-accent">Sphere</span><small>STUDENT LEARNING HUB</small></span></a><p>Learn something new. Make something meaningful.</p></div>
      <div class="footer-links"><h3>Explore</h3><a href="#courses">Courses</a><a href="#resources">Study resources</a><a href="#media">Learning media</a></div>
      <div class="footer-links"><h3>Useful links</h3><a href="https://developer.mozilla.org/" target="_blank" rel="noopener">MDN Web Docs ↗</a><a href="https://www.w3schools.com/" target="_blank" rel="noopener">W3Schools ↗</a><a href="https://www.khanacademy.org/" target="_blank" rel="noopener">Khan Academy ↗</a></div>
      <div class="footer-links"><h3>Contact</h3><a href="mailto:hello@edusphere.example">Email the platform</a><a href="#about">About EduSphere</a></div>
    </div>
    <div class="container footer-bottom"><span>© 2026 EduSphere. Created for learning.</span><span>Designed with curiosity ♡</span></div>
  </footer>
</body>
</html>
