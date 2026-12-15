import BlogPostForm from '@/components/blog-post-form';
import type { BlogPostFormData } from '@/components/blog-post-form';

export default function Edit({ blogPost }: { blogPost: BlogPostFormData }) {
    return <BlogPostForm key={blogPost.slug} blogPost={blogPost} />;
}
