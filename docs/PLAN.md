# শিশুপাঠ (Shishupath): approved plan

Approved on 25 December 2026. Change this file only when the owner agrees.

## Product

- Free learning website for Class 4 children in Bangladesh.
- Math and English first, following the topics of the NCTB 2027 textbooks. More subjects and classes later.
- Bangla interface. English lessons with English audio.
- Users: children, parents, content editors, reviewers, admin.
- Devices: low-cost Android phones on slow internet.
- Final domain: shishupath.com. Test site: shishupath.lendenerp.com.

## MVP scope

Included:

- One Math chapter, complete, first. One English chapter after the Math chapter works end to end.
- Each chapter: real-life story or problem, simple explanation, worked examples, practice with instant feedback, short quiz.
- Lessons are open to all without an account.
- Guest progress stays on the phone and moves to the account if a parent signs up.
- Parents have accounts. A child has no login, only a profile under the parent: nickname, avatar and class.
- Editors write drafts. Only a reviewer or admin publishes.
- AI voice audio: generated once, checked by a person, stored as small files.
- A chapter can be saved for offline use.

Not included: payment, chat, ads, leaderboards, teacher accounts, native apps, outside analytics.

## Technology

- Laravel 13, PHP 8.4, PostgreSQL 18, Tailwind CSS.
- Public pages: Blade with very little JavaScript. No React.
- Admin panel: Filament 5.
- Target: under 150 KB for a lesson's first load, without audio.

## Sign-in

- Phase 11: email + password, and Google.
- Phase 13: mobile number + password, and mobile number + SMS code.

## Database design

| Group | Tables | Purpose |
|---|---|---|
| Curriculum | curriculum_years, classes, subjects, courses | A course is one year + class + subject |
| Content | chapters, lessons, lesson_blocks, media | Blocks: story, explanation, example, audio |
| Questions | in lesson blocks (practice) | Practice questions live in lesson blocks, versioned with the lesson (owner decision, Phase 8). Every wrong answer has feedback text. A chapter's quiz is a `lessons` row of kind `quiz`, versioned the same way (owner decision, Phase 9) |
| People | users, social_accounts, child_profiles, consents | Parents and staff log in; children do not |
| Progress | lesson_progress, quiz_attempts, attempt_answers | Belongs to a child profile |
| Control | content_reviews, audit_logs | Who changed, approved and published |

Rules:

- Each quiz attempt has a unique ID made on the phone, so a retry is never saved twice.
- Number answers accept Bangla digits (৫) and English digits (5).
- Deleting a child profile deletes its progress.
- A course can be copied to the next curriculum year.

## Hosting

- On the existing Contabo server next to LendenERP and Safe International, set up the same way as Safe International (owner decision, Phase 15b; replaces Coolify): its own Linux user, folder, PostgreSQL database, PHP-FPM pool, Nginx site and certificate. No Docker. Steps and scripts: docs/DEPLOY.md and deploy/.
- Never change another site's files. Server snapshot before any change.
- Nightly encrypted (age) backups to the ERP's B2 bucket, kept about 30 days.
- Move to shishupath.com before the PWA is offered to the public, because an installed PWA belongs to one domain.

## Phases

| # | Phase | Works when |
|---|---|---|
| 1 | Project, CLAUDE.md, tests, GitHub | App runs and tests pass |
| 2 | Curriculum and content tables | Sample chapter loads |
| 3 | Staff login, roles and admin panel | An editor cannot publish |
| 4 | Lesson entry, preview, review, publish | A lesson goes from draft to live |
| 5 | Public lesson pages in Bangla | Reads well on a cheap phone |
| 6 | Test site, with backups (first planned on Coolify; done in Phase 15b the Safe International way) | A backup is restored successfully |
| 7 | English audio | Plays on tap, on slow internet |
| 8 | Practice with instant feedback | Right and wrong answers both teach |
| 9 | Chapter quiz | Score is calculated on the server |
| 10 | All Math chapters | Every topic in the NCTB Class 4 Math book's contents (2027 edition when online) has a published lesson with story, explanation, examples and practice, and every chapter a quiz. In four parts: 10a chapters 1–3, 10b 4–6, 10c 7–8, 10d 9–11. Lesson files are imported for review; a person publishes each one (owner decision, Phase 10) |
| 11 | Parent accounts, consent, child profiles | Parent A cannot see Parent B's child |
| 12 | Progress tracking | Guest progress moves to the account |
| 13 | Mobile number and SMS sign-in | Code limits stop abuse |
| 14 | PWA and offline chapters | A saved lesson opens without internet |
| 15 | Security review, trial with children, launch | All checks pass |
| 16 | All English units | Every unit of the NCTB Class 4 English for Today book (2027 edition when online) has published lessons covering its reading, Language Focus and writing topics, with practice, and every unit a quiz. In three parts: 16a units 1–6, 16b 7–12, 16c 13–18. Explanations are in Bangla; English words and sentences stay in English. Lessons are written as text first; staff add checked English audio clips in the admin panel later. Lesson files are imported for review; a person publishes each one (owner decision, Phase 16) |
| 17 | English audio | Every English lesson has a "listen and say" block of 4 to 8 key English lines with their Bangla meaning, each with its own clip. Clips are made once on a staff computer with Piper, a free voice program that runs on that computer, and its public-domain British English voice cori. Nothing is sent anywhere. The clips are saved next to the lesson files and imported with them. A reviewer listens to every clip before publishing (owner decision, Phase 17) |
| 18 | English Grammar | A separate "English Grammar" course beside English, for the grammar and writing topics many Dhaka schools teach in Class 4 from a printed grammar book (the owner shared a scanned copy; see docs/grammar-class4.md). Every lesson, example and question is our own; nothing is copied from that book, and its reading stories and poems are left out. 22 units, each with lessons and a quiz. In three parts: 18a units 1–8 (nouns, verbs and tenses, conjunctions, pronouns), 18b 9–15 (adjectives, adverbs, interjections, prepositions, subject–verb agreement), 18c 16–22 (kinds of sentences, objects, punctuation, writing a letter, essay, story and diary). Bangla explanations, English stays English, text only. Imported for review; a person publishes each one (owner decision, Phase 18) |
| 19 | English Grammar audio | Every English Grammar lesson has a "listen and say" block of 4 to 8 correct model sentences or key phrases from that lesson, with their Bangla meaning, each with its own clip made by the same free Piper voice (cori) as the English lessons. A reviewer listens to every clip before publishing (owner decision, Phase 19) |
| 20 | Math to the 2027 book | The 2027 Class 4 Math book (revised July 2026; the owner shared the PDF) is compared with the 2026 book page by page, and every change that touches a lesson is made: definitions, terms and added problem types, all in our own words. Each chapter shows the English title the book now prints under its Bangla title. Changed lessons are imported for review; a person publishes each one (owner decision, Phase 20) |
| 21 | English to the 2027 book | The 2027 English for Today (revised July 2026; the owner shared the PDF) is compared with the 2026 book page by page, and every change that touches a lesson is made in our own words: grammar rules, terms and unit titles. Changed lessons are imported for review; a person publishes each one (owner decision, Phase 21) |
