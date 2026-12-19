<?php

namespace App\Http\Controllers;

use App\Models\Insight;
use App\Support\ArticleTableOfContents;

class InsightController extends Controller
{
    public function show(Insight $slug)
    {
        $slug->load('featuredImageAsset:id,url,alt');

        $toc = ArticleTableOfContents::build($slug->content);
        $headings = $toc['headings'];
        $slug->content = lazy_load_rich_content_images(normalize_rich_html_media($toc['content']));

        if ($slug->hasCategory('news')) {
            $moreUpdates = Insight::published()->category('news')
                ->where('id', '!=', $slug->id)
                ->latest('published_at')
                ->latest('id')
                ->take(5)
                ->get([
                    'id', 'title', 'slug', 'excerpt', 'published_at',
                    'reading_time_minutes', 'author_name',
                ]);

            return view('news.show', [
                'article' => $slug,
                'headings' => $headings,
                'moreUpdates' => $moreUpdates ?? collect(),
            ]);
        }

        // Default: blog-style detail view (covers items tagged
        // only "blogs", or any other/future category without a
        // dedicated detail template yet)
        $relatedPosts = Insight::published()->category('blogs')
            ->with('featuredImageAsset:id,url,alt')
            ->where('id', '!=', $slug->id)
            ->latest('published_at')
            ->latest('id')
            ->take(3)
            ->get([
                'id', 'title', 'slug', 'excerpt', 'featured_image_url',
                'featured_image_url_asset_id', 'featured_image_alt', 'published_at',
                'reading_time_minutes', 'author_name', 'author_avatar_url',
            ]);

        return view('blogs.show', [
            'post' => $slug,
            'headings' => $headings ?? [],
            'relatedPosts' => $relatedPosts ?? collect(),
        ]);
    }
}
