// materials.js: JavaScript for the study materials pages.
//   1. Ask before deleting a note
//   2. Check the add/edit form before it is sent
//   3. Look up a word with the Free Dictionary API

// ---------- 1. Delete confirmation ----------
document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!confirm(form.dataset.confirm)) {
            event.preventDefault();   // Cancel was pressed: do not send the form
        }
    });
});

// ---------- 2. Add/edit form check ----------
const materialForm = document.getElementById('material-form');

if (materialForm) {
    materialForm.noValidate = true;   // use our own messages, not the browser's

    materialForm.addEventListener('submit', function (event) {
        const requiredText = {
            title: 'Enter a title.',
            topic: 'Enter a topic.',
            notes: 'Write the note.'
        };
        let firstWrong = null;

        ['title', 'topic', 'notes', 'resource_url'].forEach(function (name) {
            const field = document.getElementById(name);
            const value = field.value.trim();
            let message = '';

            if (requiredText[name] && value === '') {
                message = requiredText[name];
            } else if (name === 'resource_url' && value !== '' && !isWebLink(value)) {
                message = 'Enter a full link that starts with https:// or http://.';
            }

            field.classList.toggle('is-invalid', message !== '');
            document.getElementById(name + '-error').textContent = message;
            if (message !== '' && firstWrong === null) {
                firstWrong = field;
            }
        });

        if (firstWrong) {
            event.preventDefault();
            firstWrong.focus();
        }
    });
}

function isWebLink(text) {
    try {
        new URL(text);   // throws an error if the text is not a link
        return /^https?:\/\//i.test(text);
    } catch (error) {
        return false;
    }
}

// ---------- 3. Word meaning (Free Dictionary API, no API key needed) ----------
const wordForm = document.getElementById('word-form');

if (wordForm) {
    const wordInput  = document.getElementById('word');
    const wordResult = document.getElementById('word-result');
    const wordButton = wordForm.querySelector('button');

    wordForm.addEventListener('submit', async function (event) {
        event.preventDefault();   // stay on this page
        const word = wordInput.value.trim();

        // One word only: letters, with ' or - allowed inside it.
        if (!/^[A-Za-z]+(['-][A-Za-z]+)*$/.test(word)) {
            showText('Type one English word, using letters only.');
            wordInput.focus();
            return;
        }

        showText('Looking up "' + word + '"...');
        wordButton.disabled = true;

        // Stop waiting after 10 seconds.
        const stopper = new AbortController();
        const timer = setTimeout(function () { stopper.abort(); }, 10000);

        try {
            const response = await fetch(
                'https://api.dictionaryapi.dev/api/v2/entries/en/' + encodeURIComponent(word.toLowerCase()),
                { signal: stopper.signal }
            );

            if (response.status === 404) {   // the API uses 404 for "word not found"
                showText('No meaning found for "' + word + '". Check the spelling or try its basic form, such as "query" for "queries".');
            } else if (response.status === 429) {   // too many requests
                showText('Too many lookups right now. Wait a few minutes, then try again.');
            } else if (!response.ok) {
                showText('The dictionary is not working right now. Try again later.');
            } else {
                const entries = await response.json();
                showMeaning(entries[0]);
            }
        } catch (error) {   // no internet, too slow, or an unreadable answer
            showText('Could not reach the dictionary. Check your internet connection and try again.');
        } finally {
            clearTimeout(timer);
            wordButton.disabled = false;
        }
    });

    // Make one element with text. textContent never runs HTML, so data
    // from the API is safe to show.
    function make(tag, text) {
        const element = document.createElement(tag);
        element.textContent = text;
        return element;
    }

    function showText(text) {
        wordResult.replaceChildren(make('p', text));
    }

    function showMeaning(entry) {
        const parts = [make('h3', entry.word)];

        // One word can be a noun, a verb and so on. Show two meanings for each.
        entry.meanings.forEach(function (meaning) {
            parts.push(make('p', meaning.partOfSpeech));
            parts[parts.length - 1].className = 'word-type';

            const list = document.createElement('ol');
            meaning.definitions.slice(0, 2).forEach(function (item) {
                list.append(make('li', item.definition));
            });
            parts.push(list);
        });

        // Credit the source, usually a Wiktionary page.
        const source = (entry.sourceUrls || [])[0];
        if (source && isWebLink(source)) {
            const link = make('a', 'Source (new tab)');
            link.href = source;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            parts.push(link);
        }

        wordResult.replaceChildren(...parts);
    }
}
