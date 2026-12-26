import Quill from 'quill';

const toolbar = [
    [{ header: [1, 2, 3, false] }],
    ['bold', 'italic', 'underline'],
    [{ list: 'ordered' }, { list: 'bullet' }],
    ['link', 'blockquote'],
    ['clean'],
];

export function setupRichText() {
    document.querySelectorAll('[data-richtext]').forEach((textarea) => {
        if (!(textarea instanceof HTMLTextAreaElement) || textarea.dataset.richtextReady === '1') {
            return;
        }

        const wrap = document.createElement('div');
        wrap.className = 'uc-richtext';
        if (textarea.classList.contains('is-invalid')) {
            wrap.classList.add('is-invalid');
        }

        const editor = document.createElement('div');
        wrap.appendChild(editor);
        textarea.classList.add('d-none');
        textarea.removeAttribute('required');
        textarea.after(wrap);

        const quill = new Quill(editor, {
            theme: 'snow',
            modules: { toolbar },
        });

        const initial = textarea.value;
        if (initial !== '') {
            if (/<[a-z][\s\S]*>/i.test(initial)) {
                quill.clipboard.dangerouslyPasteHTML(initial);
            } else {
                quill.setText(initial);
            }
        }

        const sync = () => {
            const html = quill.root.innerHTML;
            textarea.value = html === '<p><br></p>' ? '' : html;
        };

        quill.on('text-change', sync);
        textarea.form?.addEventListener('submit', sync);
        textarea.dataset.richtextReady = '1';
        sync();
    });
}
