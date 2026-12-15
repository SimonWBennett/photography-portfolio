const dateFormat = new Intl.DateTimeFormat('en-GB', { dateStyle: 'long' });

export default function BlogPostDate({ date }: { date: string }) {
    return (
        <time dateTime={date} className="text-sm font-medium text-forest-green">
            {dateFormat.format(new Date(date))}
        </time>
    );
}
