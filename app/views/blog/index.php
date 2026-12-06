<?php /** @var array $blogs  @var Paginator $pager */ ?>
<div class="container">
    <header class="page-intro">
        <h1 class="display">Stories from the road</h1>
        <p class="lead">Trips, tips and honest experiences from people who rented with us.</p>
    </header>

    <div class="blog-layout section--tight">
        <aside class="blog-layout__aside">
            <div class="card">
                <?php if (Auth::check()): ?>
                    <form class="card__body" method="POST" action="<?= e(url('/api/blogs')) ?>" data-blog-form data-ajax novalidate>
                        <?= Csrf::field() ?>
                        <h2>Share your story</h2>
                        <?php partial('field', ['name' => 'title', 'label' => 'Title', 'required' => true, 'attrs' => ['maxlength' => Blog::TITLE_MAX, 'data-counter' => true, 'placeholder' => 'e.g. Family trip to Sylhet in a Noah']]); ?>
                        <?php partial('field', ['name' => 'content', 'label' => 'Your story', 'type' => 'textarea', 'required' => true, 'attrs' => ['maxlength' => Blog::CONTENT_MAX, 'data-counter' => true, 'rows' => 6]]); ?>
                        <div class="form-actions"><button class="btn btn--primary btn--block" type="submit">Publish story</button></div>
                    </form>
                <?php else: ?>
                    <div class="card__body">
                        <h2>Share your story</h2>
                        <p class="muted">Log in to tell other customers about your trip.</p>
                        <div class="cluster"><a class="btn btn--primary" href="<?= e(url('/login')) ?>">Log in</a><a class="btn btn--ghost" href="<?= e(url('/register')) ?>">Create account</a></div>
                    </div>
                <?php endif; ?>
            </div>
        </aside>

        <section class="blog-feed" aria-label="Stories" data-blog-feed>
            <?php foreach ($blogs as $blog): ?>
                <?php partial('blog-post', ['blog' => $blog]); ?>
            <?php endforeach; ?>
            <?php if (!$blogs): ?>
                <div data-blog-empty><?php partial('empty-state', ['icon' => 'book', 'title' => 'No stories yet', 'text' => 'Be the first to share how your trip went.']); ?></div>
            <?php endif; ?>
            <?php partial('pagination', ['pager' => $pager, 'label' => 'Story pages']); ?>
        </section>
    </div>
</div>
