export default function MarkdownBody({ bodyHtml }: { bodyHtml: string }) {
    return (
        <div
            className="blog-body"
            dangerouslySetInnerHTML={{ __html: bodyHtml }}
        />
    );
}
