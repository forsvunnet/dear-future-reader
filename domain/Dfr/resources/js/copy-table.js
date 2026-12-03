// Copies a table to the clipboard as Markdown, CSV or TSV.
// CopyableTableRenderer and RenderTable put each text in a data attribute on the element with x-data="copyTable".
// RenderTable also gives data-file, so copyFile can ask ThingPage::fileText for the full file.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('copyTable', () => ({
        message: '',

        copy(format) {
            return this.write(Promise.resolve(this.$root.dataset[format]), format);
        },

        copyFile(format) {
            this.message = 'Copying…';

            return this.write(this.$wire.fileText(this.$root.dataset.file, format), format);
        },

        // The clipboard call starts in the click, with a promise of the text.
        // Safari blocks a copy that starts after the text has come back from the server.
        async write(text, format) {
            // The browser has navigator.clipboard only on localhost and HTTPS.
            try {
                const blob = text.then((value) => new Blob([value], { type: 'text/plain' }));
                await navigator.clipboard.write([new ClipboardItem({ 'text/plain': blob })]);
                this.message = `Copied as ${format.toUpperCase()}.`;
            } catch {
                this.message = 'The browser did not allow the copy.';
            }
        },
    }));
});
