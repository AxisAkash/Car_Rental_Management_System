<?php
class BlogController extends Controller
{
    private const PER_PAGE = 10;

    public function index(): void
    {
        $blogs = new Blog();
        $pager = Paginator::fromRequest($blogs->count(), self::PER_PAGE);
        $this->view('blog/index', [
            'title' => 'Stories',
            'metaDescription' => 'Trips, tips and rental experiences shared by Nordvale Drive customers in Dhaka.',
            'pageType' => 'marketing',
            'blogs' => $blogs->paginate($pager->perPage, $pager->offset()),
            'pager' => $pager,
            'scripts' => ['blog'],
        ]);
    }

    /** POST /api/blogs: returns only the new post (as ready-made HTML), not the whole list. */
    public function store(): void
    {
        Auth::requireLogin();
        Csrf::requireValid();
        $title = trim(Request::input('title'));
        $content = trim(Request::input('content'));

        $validator = (new Validator())
            ->required('title', $title, 'Title')->max('title', $title, Blog::TITLE_MAX, 'Title')
            ->required('content', $content, 'Story')->max('content', $content, Blog::CONTENT_MAX, 'Story');
        if (!$validator->passes()) {
            $this->json(['success' => false, 'message' => 'Please fix the highlighted fields.', 'errors' => $validator->errors], 422);
        }

        $blogs = new Blog();
        $post = $blogs->findWithAuthor($blogs->create(Auth::id(), $title, $content));
        $this->json([
            'success' => true,
            'message' => 'Your story is live.',
            'id' => (int) $post['id'],
            'html' => View::capture('partials/blog-post', ['blog' => $post]),
        ], 201);
    }

    /** POST /api/blogs/{id}/delete: returns only the deleted id. */
    public function delete(string $id): void
    {
        Auth::requireLogin();
        Csrf::requireValid();
        $blogModel = new Blog();
        $blog = $blogModel->find((int) $id);
        if (!$blog) {
            $this->json(['success' => false, 'message' => 'That story was already deleted.'], 404);
        }
        if (!Auth::isAdmin() && (int) $blog['user_id'] !== Auth::id()) {
            $this->json(['success' => false, 'message' => 'You can only delete your own stories.'], 403);
        }
        $blogModel->delete((int) $blog['id']);
        $this->json(['success' => true, 'message' => 'Story deleted.', 'id' => (int) $blog['id']]);
    }
}
