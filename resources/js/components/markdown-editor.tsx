import '@mdxeditor/editor/style.css';
import {
    BlockTypeSelect,
    BoldItalicUnderlineToggles,
    closeImageDialog$,
    CreateLink,
    headingsPlugin,
    imageDialogState$,
    imagePlugin,
    InsertImage,
    linkDialogPlugin,
    linkPlugin,
    listsPlugin,
    ListsToggle,
    markdownShortcutPlugin,
    MDXEditor,
    quotePlugin,
    saveImage$,
    toolbarPlugin,
    UndoRedo,
    useCellValue,
    usePublisher,
} from '@mdxeditor/editor';
import type { MDXEditorMethods } from '@mdxeditor/editor';
import { useRef, useState } from 'react';
import InputError from '@/components/input-error';
import MarkdownPhotoPicker from '@/components/markdown-photo-picker';
import { Button } from '@/components/ui/button';
import { useAppearance } from '@/hooks/use-appearance';
import { useCan } from '@/hooks/use-can';

function InsertPhoto() {
    return useCan('images.read') ? <InsertImage /> : null;
}

function ImageDialog() {
    const state = useCellValue(imageDialogState$);
    const close = usePublisher(closeImageDialog$);
    const save = usePublisher(saveImage$);

    return !useCan('images.read') || state.type === 'inactive' ? null : (
        <MarkdownPhotoPicker onClose={close} onSelect={save} />
    );
}

const plugins = [
    headingsPlugin(),
    listsPlugin(),
    quotePlugin(),
    linkPlugin({
        disableAutoLink: true,
        validateUrl: (url) => /^(https?:\/\/|\/(?!\/)|#)/i.test(url),
    }),
    linkDialogPlugin(),
    imagePlugin({
        ImageDialog,
        disableImageResize: true,
        allowSetImageDimensions: false,
    }),
    markdownShortcutPlugin(),
    toolbarPlugin({
        toolbarContents: () => (
            <>
                <UndoRedo />
                <BlockTypeSelect />
                <BoldItalicUnderlineToggles options={['Bold', 'Italic']} />
                <ListsToggle options={['bullet', 'number']} />
                <CreateLink />
                <InsertPhoto />
            </>
        ),
    }),
];

export default function MarkdownEditor({
    initialMarkdown,
}: {
    initialMarkdown: string;
}) {
    const browseImages = useCan('images.read');
    const editor = useRef<MDXEditorMethods>(null);
    const source = useRef<HTMLTextAreaElement>(null);
    const [choosingPhoto, setChoosingPhoto] = useState(false);
    const [markdown, setMarkdown] = useState(initialMarkdown);
    const [useSource, setUseSource] = useState(false);
    const [pasteError, setPasteError] = useState('');
    const { resolvedAppearance } = useAppearance();

    if (useSource) {
        return (
            <>
                <p className="text-sm text-muted-foreground">
                    This content uses formatting the visual editor cannot
                    display. Edit the Markdown directly.
                </p>
                {browseImages && (
                    <Button
                        type="button"
                        variant="outline"
                        className="justify-self-start"
                        onClick={() => setChoosingPhoto(true)}
                    >
                        Insert image
                    </Button>
                )}
                {browseImages && choosingPhoto && (
                    <MarkdownPhotoPicker
                        onClose={() => setChoosingPhoto(false)}
                        onSelect={({ src, altText }) => {
                            const alt = altText.replace(/[\\[\]]/g, '\\$&');
                            const url = src.replace(
                                /[()\s]/g,
                                (char) => '%' + char.charCodeAt(0).toString(16),
                            );
                            source.current?.setRangeText(
                                `![${alt}](${url})`,
                                source.current.selectionStart,
                                source.current.selectionEnd,
                                'end',
                            );
                            setChoosingPhoto(false);
                        }}
                    />
                )}
                <textarea
                    ref={source}
                    id="body"
                    name="body"
                    aria-labelledby="body-label"
                    aria-describedby="body-hint body-error"
                    required
                    maxLength={100000}
                    defaultValue={initialMarkdown}
                    rows={14}
                    className="w-full rounded-md border border-input bg-white p-3 font-mono text-sm text-black shadow-xs focus-visible:ring-2 focus-visible:ring-ring"
                />
            </>
        );
    }

    return (
        <div
            id="body"
            role="group"
            aria-labelledby="body-label"
            aria-describedby="body-hint body-error"
            className="min-w-0 rounded-md border border-input shadow-xs focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50"
            onKeyDownCapture={(event) => {
                if (
                    (event.ctrlKey || event.metaKey) &&
                    event.key.toLowerCase() === 'u'
                ) {
                    event.preventDefault();
                    event.stopPropagation();
                }
            }}
            onDropCapture={(event) => {
                event.preventDefault();
                event.stopPropagation();
            }}
            onPasteCapture={(event) => {
                const target = event.target;

                if (
                    !(target instanceof HTMLElement) ||
                    !target.isContentEditable
                ) {
                    return;
                }

                event.preventDefault();
                event.stopPropagation();
                const text = event.clipboardData.getData('text/plain');

                if (
                    !text ||
                    /<(?:[!?/]|[a-z][\w-]*(?=[\s/>]))|\b(?:javascript|vbscript|data)\s*:/i.test(
                        text,
                    )
                ) {
                    setPasteError('Paste Markdown without HTML or scripts.');

                    return;
                }

                editor.current?.insertMarkdown(text);
            }}
        >
            <input type="hidden" name="body" value={markdown} />
            <MDXEditor
                ref={editor}
                markdown={initialMarkdown}
                trim={false}
                suppressHtmlProcessing
                plugins={plugins}
                className={resolvedAppearance === 'dark' ? 'dark-theme' : ''}
                contentEditableClassName="min-h-72 rounded-b-md bg-white [--baseTextContrast:#000] [--baseText:#000] [--baseBg:#f3f4f6] wrap-anywhere text-sm leading-relaxed [&_a]:underline [&_blockquote]:border-l-2 [&_blockquote]:pl-4 [&_blockquote]:italic [&_h1]:text-2xl [&_h2]:text-xl [&_h3]:text-lg [&_ol]:list-decimal [&_ol]:pl-6 [&_ul]:list-disc [&_ul]:pl-6 [&>*+*]:mt-3 [&_:is(h1,h2,h3,h4,h5,h6)]:font-semibold"
                onChange={(value, initialNormalization) => {
                    if (initialNormalization) {
                        return;
                    }

                    setMarkdown(value);
                    setPasteError('');
                }}
                onError={({ source }) => {
                    if (
                        initialMarkdown &&
                        source.trim() === initialMarkdown.trim()
                    ) {
                        setUseSource(true);

                        return;
                    }

                    // An import error also emits the rejected source as a change.
                    queueMicrotask(() => {
                        editor.current?.setMarkdown(markdown);
                        setMarkdown(markdown);
                        setPasteError(
                            'Unsupported content. Your previous text was kept.',
                        );
                    });
                }}
            />
            {pasteError && (
                <InputError role="alert" className="p-3" message={pasteError} />
            )}
        </div>
    );
}
