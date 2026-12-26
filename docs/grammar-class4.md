# Class 4 English Grammar (Phase 18)

Many Dhaka schools teach Class 4 grammar from a printed grammar book alongside the NCTB *English for Today*. In December 2026 the owner shared a scanned copy of one, a book of about 120 pages and 30 units. The scans are not in this repository.

We used the scans **only to see which topics Class 4 children are taught and in what order**. Grammar topics belong to nobody. That book's explanations, example sentences, exercises, stories, poems and pictures belong to its publisher, so none of them is copied or reworded here. Every lesson in `database/content/class-4/english-grammar/` is our own. `tests/Feature/Content/GrammarLessonFilesTest.php` fails if the book's title or its characters' names turn up in a lesson.

## What the printed book covers, and what we made of it

| Book unit (topic only) | Book pages | Our unit |
|---|---|---|
| 1 Revision of Class 3 grammar | 7–10 | Spread over our units 1–8 |
| 2 Nouns: compound, collective, concrete, abstract | 11–15 | 1 Kinds of Nouns |
| 3 Nouns: number; countable and uncountable | 16–20 | 2 Nouns: One or Many |
| 4 Verbs: four forms, six tenses | 21–23 | 3 Verb Forms and Tenses |
| 5 The -ing form | 24–26 | 4 The -ing Form |
| 6 Past participles and perfect tenses | 27–32 | 5 Past Participles and Perfect Tenses |
| 7 Conjunctions | 33–34 | 6 Joining Words: Conjunctions |
| 8 Reading story (a classic novel, adapted) | 35–37 | Left out |
| 9 Poem (a classic nonsense poem) | 38–39 | Left out |
| Test 1 | 40–42 | Our unit quizzes |
| 10 Pronouns | 43–47 | 7 Pronouns |
| 11 Personal pronouns; possessives | 48–51 | 8 Personal and Possessive Pronouns |
| 12 Adjectives: qualitative, quantitative, demonstrative | 52–55 | 9 Kinds of Adjectives |
| 13 Adjectives: degrees of comparison | 56–60 | 10 Comparing with Adjectives |
| 14 Adverbs of manner, place and time | 61–63 | 11 Adverbs: How, Where and When |
| 15 Adverbs: degrees of comparison | 64–65 | 12 Comparing with Adverbs |
| 16 Interjections | 66–67 | 13 Interjections |
| 17 Prepositions | 68–70 | 14 Prepositions |
| 18–20 Reading stories (folk tale and classic novels, adapted) | 71–79 | Left out |
| Test 2 | 80–82 | Our unit quizzes |
| 21 Agreement of verb with subject | 83–87 | 15 Subject and Verb Agreement |
| 22 Kinds of sentences | 88–91 | 16 Kinds of Sentences |
| 23 Transitive and intransitive verbs; objects | 92–99 | 17 Transitive and Intransitive Verbs |
| 24 Punctuation: end marks, comma, capitals | 100–102 | 18 Punctuation |
| 25–26 Reading story and poem (a fable, a classic poem) | 103–109 | Left out |
| 27 Writing a letter | 110–113 | 19 Writing a Letter |
| 28 Writing an essay | 114–118 | 20 Writing an Essay |
| 29 Writing a story from an outline | 119–122 | 21 Writing a Story |
| 30 Writing a diary | 123–124 | 22 Writing a Diary |

The reading units are left out because their texts are other writers' stories and poems. The NCTB English course already gives children reading practice.

## How it fits the site

- It is a separate subject: slug `english-grammar`, named "English Grammar" on the home page. Its course is in units, like English.
- The 22 units are created by `Class4GrammarUnitsSeeder`. Lessons are imported with `php artisan shishupath:import-lessons` and wait for a reviewer, like every other lesson.
- Explanations are in Bangla, and the English stays in English.
- Since Phase 19, each lesson has a "শুনি ও বলি" (listen and say) block. It holds correct model sentences from the lesson, never a mistake example, with clips from the same free voice as the English lessons (docs/ops/english-audio.md).
- Some topics go beyond the NCTB Class 4 book, such as perfect tenses, abstract nouns and objects. The lessons keep the examples short and everyday.

## Parts

- **18a:** units 1–8 (nouns, verbs and tenses, conjunctions, pronouns)
- **18b:** units 9–15 (adjectives, adverbs, interjections, prepositions, subject–verb agreement)
- **18c:** units 16–22 (kinds of sentences, objects, punctuation, and the four kinds of writing)
