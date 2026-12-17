export default function MarkdownBody({ bodyHtml }: { bodyHtml: string }) {
    return (
        <div
            className="markdown-body"
            dangerouslySetInnerHTML={{ __html: bodyHtml }}
        />
    );
}
