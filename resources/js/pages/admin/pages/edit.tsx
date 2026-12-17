import PageForm from '@/components/page-form';
import type { PageFormData } from '@/components/page-form';

export default function Edit({ page }: { page: PageFormData }) {
    return <PageForm key={page.slug} page={page} />;
}
