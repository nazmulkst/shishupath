# শিশুপাঠ (Shishupath): trial with children

- **What:** 6 to 10 Class 4 children use the test site (https://shishupath.lendenerp.com) on ordinary phones while adults watch and take notes. Their parents try the parent side.
- **Why:** to find what confuses children, what breaks on cheap phones and slow internet, and what is wrong in the lessons, before the site goes public. Phase 15 is done only when the checks in section 6 pass.
- **Who runs it:** the owner, with one helper per two children. A Class 4 teacher, if one can come, is the most useful helper.
- **Time:** two sessions of about 60 minutes, a few days apart. If a second session is not possible, run session 1 only; the section 6 rules say what that leaves untested.

Pages 1 to 6 are for the people running the trial. Pages 7 onwards are handouts in Bangla, ready to print: the parent letter and consent form, the helper's sheet, the parent questions and the problem log.

---

## 1. What the trial must show

| # | Question | How we see it |
|---|---|---|
| 1 | Can a child open a lesson and work through it **alone**? | Helper's sheet: where the child got stuck, where an adult had to help |
| 2 | Do the story, explanation and examples make sense to a 9 or 10 year old? | The child explains one example back in their own words |
| 3 | Does feedback on a wrong answer help the child get it right next time? | Helper watches the next try after a wrong answer |
| 4 | Is the quiz fair: not too easy, not too hard, and the score makes sense to the child? | Score, time taken, the child's reaction |
| 5 | Is the site fast enough on the children's own phones and mobile data? | Seconds until the lesson text appears; audio starts on tap |
| 6 | Does a saved chapter open with no internet? | Airplane-mode test on each Android phone |
| 7 | Can a parent sign up, add the child, give consent and see progress without help? | Parent task list and parent questions |
| 8 | Is any lesson content wrong? Any mistake in the maths, a spelling error, a picture that does not match the text, or a wrong answer marked right? | Problem log |

Not part of this trial: English lessons. There is no English chapter yet; the plan adds one after the Math chapters work end to end. Run a small second trial for English when it exists.

## 2. Privacy and consent rules

These follow the project rules (children have no login; we store only a nickname, avatar, class and progress) and apply to everyone running the trial.

- **Written consent first.** No child takes part without a signed consent form from a parent or guardian (handout A). The child is also asked, in simple words, if they want to try. A child may stop at any time without giving a reason. Stopping is never treated as a failure.
- **A parent stays in the room**, or another adult the parent chose.
- **No names on notes.** Each child gets a code (C1, C2, …). Helpers write only the code, class and phone model on their sheets. The list linking codes to names stays on the consent forms, kept by the owner in one envelope.
- **No photos, video, audio recording or screen recording** of children. If a screen problem must be shown, photograph the screen only after the child has left that page, with no child in the picture.
- **No real names in the app.** If a parent makes a child profile, they use a nickname. Parent accounts made in the trial are real accounts; parents can keep them or delete them (**parent page → delete account** removes the account and every child's progress).
- **Nothing about a child goes into GitHub issues, chat or email:** describe the problem, the page and the phone, never the child.
- **After the trial:** keep the consent forms and the code list until the trial report is written, then shred the code list. Keep the signed consent forms locked away for one year, then shred them. Helper sheets keep only codes, so they can be kept with the report.
- **Thank-you gifts** (a pencil box or similar) are fine. Do not tie them to scores.

## 3. Before the trial

### Two weeks before

- [ ] Choose the chapters. Recommended: **Chapter 3, গুণ (multiplication)** for session 1, because it has the audio sample and most children have met it in class. **Chapter 7, সাধারণ ভগ্নাংশ (fractions)** for session 2, because it is harder and shows whether explanations hold up. Choose chapters the children have already started at school; the site supports school learning and does not replace it.
- [ ] The multiplication chapter's placeholder English clip (espeak-ng voice, from the seeder) is replaced with checked audio.
- [ ] Every lesson and the quiz in those chapters is **published** and has been checked with docs/content-review.md, ideally by a Class 4 teacher.
- [ ] Find 6 to 10 children in Class 4. Aim for a mix: boys and girls, Bangla-medium schools, a few who find maths hard, and at least half using a family phone that is cheap or old.
- [ ] Give each parent handout A and get it signed. Ask them to bring the phone the child normally uses, charged, with some mobile data.
- [ ] Book a room with tables, light and a power strip. Wi-Fi is not needed: children should use mobile data, like at home.
- [ ] Brief the helpers (30 minutes): read sections 2, 4 and 5, practise with the helper's sheet (handout B) on one lesson.

### The day before

- [ ] The test site loads, and the latest deploy has finished (docs/DEPLOY.md section 6).
- [ ] Last night's backup ran (`/var/log/shishupath-backup.log`).
- [ ] Sign in to /admin and confirm the trial chapters show as published.
- [ ] Parent sign-in works on your own phone: email + password, Google, and mobile number + SMS code. **The Alpha SMS balance has room for about 30 messages**, and `SMS_DRIVER=alpha` is set.
- [ ] On one cheap Android phone: open a trial chapter, tap **অধ্যায়টি ফোনে রাখি**, turn on airplane mode, open a lesson and play its audio.
- [ ] Print: handout B (one per child per session, plus spares), handout C (one per parent), handout D (three copies), and spare copies of handout A.
- [ ] Bring a watch or phone stopwatch for each helper, pens, and two spare charged Android phones in case a child's phone fails.

## 4. Session plan

Each session is about 60 minutes. One helper sits with two children, slightly behind them, and does not touch the phone unless the child is stuck for more than a minute or asks for help. Every time a helper helps, they write it down: that is the most important note.

### Session 1: first use (about 60 minutes)

| Time | What happens |
|---|---|
| 0–5 min | Welcome. Say: "We made a website for Class 4 maths. We want to see where it is easy and where it is hard. If something is hard, the website is wrong, not you." Ask each child if they want to try. |
| 5–10 min | Helpers note each phone: model, Android version, browser, mobile network. |
| 10–15 min | **Task 1: find the lesson.** Give the child the address on a card. Say only: "Find the multiplication chapter and open the first lesson." Time it. |
| 15–35 min | **Task 2: work through one lesson alone.** Story, explanation, examples, practice. Helpers watch: does the child read or skip? Do they use the hint and feedback? What do they do after a wrong answer? |
| 35–40 min | **Task 3: explain back.** The helper points to one worked example and asks: "Tell me how this one was done." Write down whether the child can explain it. |
| 40–50 min | **Task 4: the chapter quiz.** Time it. Note the score and what the child says when they see it. |
| 50–55 min | **Task 5: save for offline** (Android only). Ask the child to save the chapter. Then the helper turns on airplane mode and the child opens a lesson again. |
| 55–60 min | Short chat, three questions only: "What did you like?", "What was hard?", "Would you use it at home?" Thank the child. |

**Meanwhile, the parents** do the parent task list in handout C on their own phone, in the same room, and answer its questions. The owner helps only when a parent is stuck, and notes where.

### Session 2: a few days later (about 60 minutes)

The gap shows whether children come back on their own and whether saved chapters still open.

| Time | What happens |
|---|---|
| 0–5 min | Ask: "Did you open শিশুপাঠ at home? What did you do?" (Parents may answer too.) |
| 5–10 min | **Task 6: offline after days.** Airplane mode on; the child opens the chapter saved in session 1. |
| 10–40 min | **Task 7: a harder lesson.** The second chapter (fractions recommended), same notes as task 2. |
| 40–50 min | **Task 8: the second chapter's quiz.** |
| 50–55 min | **Task 9: progress** (only for children whose parent made a profile). The parent opens the child's progress page with the child; the helper notes whether both understand it. |
| 55–60 min | Short chat and thanks. |

### What helpers should and should not say

- **Do:** "What do you think you should do?", "What are you looking for?", "Take your time."
- **Do not:** point at the screen, read the question aloud for the child, say "right" or "wrong", or explain the maths. If the child is stuck for more than a minute, help with the smallest possible step and write it down.

## 5. Notes and the problem log

- **Handout B, one per child per session:** tasks, times, where the child got stuck, every help given.
- **Handout D, the problem log:** anything that broke or was wrong in the content. One line per problem, with the page address, the phone and what happened.
- **Load time:** for task 2, the helper counts the seconds from tapping the lesson until the lesson text appears, and writes the number on the sheet. Under 5 seconds is good; over 10 is a problem.
- **The same day,** the owner collects every sheet and types the problem log into one list (a GitHub issue per problem, with the label `trial`, or one shared document). Describe phones and pages, never children.

## 6. When the trial passes

### Must pass: launch waits until all of these are true

- [ ] **No content error is left:** every maths, answer-marking or spelling problem in the log is fixed and republished through the review gate.
- [ ] **No child lost work or saw an error page** (a blank page, "500", or a quiz that would not submit), or the cause is fixed and checked again on the same kind of phone.
- [ ] **At least 3 of every 4 children** finished task 2 (one full lesson with its practice) with **at most two** helps.
- [ ] **At least 3 of every 4 children** could explain the worked example back (task 3).
- [ ] **Offline worked** on every Android phone where saving succeeded (task 5, and task 6 if session 2 ran). Any phone where saving failed has a known reason (for example, too little storage) that the site shows clearly.
- [ ] **Lesson text appeared within 10 seconds** on every phone, on mobile data.
- [ ] **At least 3 of every 4 parents** finished the parent task list (sign up, consent, child profile) without help.
- [ ] **Every problem in the log has a decision:** fixed, or written down as "after launch" with a reason the owner agrees to.

### Good to see (these do not block the launch)

- Children used the feedback after a wrong answer and got the next try right.
- Quiz scores are spread out. If almost everyone scores full marks or almost no one passes, the quiz needs work.
- Some children opened the site at home between sessions without being told to.

If session 2 could not be held, tasks 6 to 9 are untested. Record that in the report, and check offline-after-days on two of your own phones before the launch.

## 7. After the trial

1. **Within two days:** the owner writes a one-page report from the sheets, using the section 6 list as headings, with counts only (for example, "7 of 8 children finished task 2"). No names. Save it as docs/trial/report.md.
2. **Sort the problem log:**
   - Content problems go to the editors and reviewers.
   - Site problems go into the next PR, as one change per problem with a test.
   - Wishes ("it should have games") go in a list for after launch.
3. **Fix, then check again** on the phone where the problem happened. Mark each line in the log.
4. **When every must-pass box in section 6 is ticked,** Phase 15 moves on to the launch: the move to shishupath.com (docs/DEPLOY.md section 8) and the launch checklist.
5. Send parents a short thank-you message with a link to the site. Remind them they can delete their account at any time.

---

## Handout A: অভিভাবকের জন্য চিঠি ও সম্মতিপত্র

**শিশুপাঠ** চতুর্থ শ্রেণির শিশুদের জন্য একটি বিনা মূল্যের শেখার ওয়েবসাইট। সবার জন্য খোলার আগে আমরা কয়েকজন শিশুকে নিয়ে এটি পরীক্ষা করতে চাই। দেখতে চাই কোথায় বুঝতে সুবিধা হয় আর কোথায় কঠিন লাগে। আপনার সন্তানকে এতে অংশ নিতে আমন্ত্রণ জানাচ্ছি।

**কী হবে**

- দুটি বৈঠক, প্রতিটি প্রায় এক ঘণ্টা: তারিখ ________________ ও ________________, স্থান ________________________।
- আপনার সন্তান নিজের বা পরিবারের ফোনে গণিতের একটি পাঠ পড়বে, অনুশীলন করবে আর একটি ছোট কুইজ দেবে। একজন সহায়ক পাশে বসে খাতায় লিখবেন কোথায় সে আটকে গেছে।
- এটা কোনো পরীক্ষা নয়। কুইজের নম্বর কোথাও পাঠানো হবে না। কিছু কঠিন লাগলে দোষ ওয়েবসাইটের, শিশুর নয়।
- আপনি নিজের ফোনে অভিভাবকের অংশটি চালিয়ে দেখবেন এবং কয়েকটি প্রশ্নের উত্তর দেবেন।
- পুরো সময় আপনি বা আপনার বেছে নেওয়া একজন বড় মানুষ ঘরে থাকবেন।

**আপনার সন্তানের তথ্য**

- আমাদের খাতায় শিশুর নাম লেখা হবে না, শুধু একটি সংকেত (যেমন C3), শ্রেণি আর ফোনের মডেল।
- শিশুর কোনো ছবি, ভিডিও, ভয়েস রেকর্ড বা স্ক্রিন রেকর্ড নেওয়া হবে না।
- ওয়েবসাইটে শিশুর কোনো লগইন নেই। আপনি চাইলে অভিভাবক অ্যাকাউন্ট খুলে শিশুর একটি ডাকনাম রাখতে পারেন। আসল নাম দেবেন না। সাইটে শুধু ডাকনাম, ছবি-চিহ্ন, শ্রেণি আর শেখার অগ্রগতি রাখা হয়।
- অ্যাকাউন্টটি যেকোনো সময় মুছে ফেলা যায়। মুছলে শিশুর সব অগ্রগতিও মুছে যায়।
- সাইটে কোনো বিজ্ঞাপন, চ্যাট বা বাইরের ট্র্যাকিং নেই।
- এই পত্রটি ও নামের তালিকা আয়োজক তালাবদ্ধ করে রাখবেন। প্রতিবেদন লেখা হলে নামের তালিকা নষ্ট করা হবে, আর এই পত্রটি এক বছর পর নষ্ট করা হবে।

**আপনার অধিকার**

অংশ নেওয়া পুরোপুরি আপনার ইচ্ছা। আপনি বা আপনার সন্তান যেকোনো সময় কোনো কারণ না বলে থেমে যেতে পারেন। প্রশ্ন থাকলে যোগাযোগ করুন: ________________________________

✂ - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - -

**সম্মতিপত্র**

আমি ওপরের লেখা পড়েছি বা আমাকে পড়ে শোনানো হয়েছে। আমার সন্তান শিশুপাঠের পরীক্ষায় অংশ নিতে পারবে।

| | |
|---|---|
| শিশুর নাম | |
| শিশুর শ্রেণি ও বিদ্যালয় | |
| অভিভাবকের নাম | |
| শিশুর সাথে সম্পর্ক | |
| মোবাইল নম্বর | |
| স্বাক্ষর ও তারিখ | |
| শিশুর সংকেত (আয়োজক লিখবেন) | C ___ |

## Handout B: সহায়কের খাতা (প্রতি শিশু, প্রতি বৈঠকে একটি)

শিশুর নাম লিখবেন না। নিজে স্ক্রিন ছোঁবেন না। প্রতিবার সাহায্য করলে লিখে রাখুন।

| | |
|---|---|
| শিশুর সংকেত | C ___ |
| বৈঠক | ১ / ২ |
| তারিখ | |
| সহায়ক | |
| ফোনের মডেল ও অ্যান্ড্রয়েড সংস্করণ | |
| ব্রাউজার | Chrome / অন্য: ________ |
| নেটওয়ার্ক | মোবাইল ডেটা (অপারেটর: ________) / Wi‑Fi |

**কাজগুলো**

| কাজ | সময় (মিনিট) | নিজে পেরেছে? | কতবার সাহায্য লেগেছে | কোথায় আটকেছে, কী বলেছে |
|---|---|---|---|---|
| ১. পাঠ খুঁজে খোলা | | হ্যাঁ / না | | |
| ২. একটি পাঠ পুরো পড়া ও অনুশীলন | | হ্যাঁ / না | | |
| পাঠের লেখা আসতে কত সেকেন্ড লাগল | ______ সেকেন্ড | | | |
| অডিও চাপলে বাজল? | | হ্যাঁ / না / অডিও নেই | | |
| ৩. উদাহরণটি নিজের ভাষায় বুঝিয়ে বলা | | পেরেছে / আংশিক / পারেনি | | |
| ৪. কুইজ | | হ্যাঁ / না | | নম্বর: ____ / ____ |
| ৫. অফলাইনে রাখা ও খোলা | | রাখা গেছে / খুলেছে / পারেনি | | |
| ৬. কয়েক দিন পর অফলাইনে খোলা (বৈঠক ২) | | খুলেছে / খোলেনি | | |
| ৭. কঠিন পাঠ (বৈঠক ২) | | হ্যাঁ / না | | |
| ৮. দ্বিতীয় কুইজ (বৈঠক ২) | | হ্যাঁ / না | | নম্বর: ____ / ____ |
| ৯. অভিভাবকের সাথে অগ্রগতি দেখা (বৈঠক ২) | | বুঝেছে / বোঝেনি | | |

**ভুল উত্তরের পর কী হলো?** (যতবার দেখবেন, লিখুন)

| প্রশ্ন / পাঠ | ভুলের পর কথাটা পড়েছে? | পরের চেষ্টায় ঠিক হয়েছে? |
|---|---|---|
| | হ্যাঁ / না | হ্যাঁ / না |
| | হ্যাঁ / না | হ্যাঁ / না |
| | হ্যাঁ / না | হ্যাঁ / না |
| | হ্যাঁ / না | হ্যাঁ / না |

**শেষের তিন প্রশ্ন** (শিশুর কথাই লিখুন)

- কী ভালো লেগেছে? ________________________________________________
- কী কঠিন লেগেছে? ________________________________________________
- বাড়িতে ব্যবহার করবে? ________________________________________________

**অন্য কিছু চোখে পড়েছে?** ________________________________________________

## Handout C: অভিভাবকের কাজ ও প্রশ্ন

নিজের ফোনে নিচের কাজগুলো করে দেখুন। আটকে গেলে আয়োজককে ডাকুন। আটকে যাওয়াটাই আমাদের জন্য দরকারি তথ্য।

**কাজগুলো**

| কাজ | নিজে পেরেছেন? | কোথায় আটকেছেন |
|---|---|---|
| ১. শিশুপাঠে অভিভাবক অ্যাকাউন্ট খোলা: ইমেইল, Google বা মোবাইল নম্বর, যেটা আপনার সুবিধা | হ্যাঁ / না | |
| মোবাইল নম্বর দিলে SMS কোড কত সেকেন্ডে এল | ______ সেকেন্ড | |
| ২. সম্মতি দেওয়া | হ্যাঁ / না | |
| ৩. শিশুর একটি প্রোফাইল খোলা (শুধু ডাকনাম) | হ্যাঁ / না | |
| ৪. শিশুর অগ্রগতির পাতা খোলা | হ্যাঁ / না | |
| ৫. সাইন আউট করে আবার সাইন ইন করা | হ্যাঁ / না | |

**প্রশ্ন** (একটিতে গোল দাগ দিন)

| প্রশ্ন | উত্তর |
|---|---|
| অ্যাকাউন্ট খোলা কেমন লাগল? | সহজ / মোটামুটি / কঠিন |
| সম্মতির পাতার কথা বুঝতে পেরেছেন? | হ্যাঁ / কিছুটা / না |
| অগ্রগতির পাতা দেখে বুঝলেন সন্তান কী শিখেছে? | হ্যাঁ / কিছুটা / না |
| সন্তানের তথ্য নিয়ে কোনো দুশ্চিন্তা আছে? | না / হ্যাঁ: ____________________ |
| বাড়িতে সন্তানকে এটি ব্যবহার করতে দেবেন? | হ্যাঁ / হয়তো / না |
| মাসে মোবাইল ডেটার খরচ নিয়ে চিন্তা আছে? | না / কিছুটা / হ্যাঁ |

**আর কিছু বলতে চান?**

________________________________________________________________________

________________________________________________________________________

ট্রায়ালের পর অ্যাকাউন্ট রাখতে না চাইলে: অভিভাবকের পাতা → অ্যাকাউন্ট মুছুন। এতে আপনার ও শিশুর সব তথ্য মুছে যাবে।

## Handout D: সমস্যার তালিকা

এখানে লিখুন যা ভেঙেছে বা ভুল। যেমন: গণিতের ভুল, বানান ভুল, ঠিক উত্তরকে ভুল বলা, ছবি না মেলা, পাতা না খোলা, বোতাম চাপা না যাওয়া। শিশুর নাম লিখবেন না।

| # | পাতা / পাঠ (ঠিকানা) | ফোন ও ব্রাউজার | কী হয়েছে | কতজনের ক্ষেত্রে | ধরন: বিষয়বস্তু / সাইট / চাওয়া |
|---|---|---|---|---|---|
| 1 | | | | | |
| 2 | | | | | |
| 3 | | | | | |
| 4 | | | | | |
| 5 | | | | | |
| 6 | | | | | |
| 7 | | | | | |
| 8 | | | | | |
| 9 | | | | | |
| 10 | | | | | |
| 11 | | | | | |
| 12 | | | | | |

**আয়োজক পরে পূরণ করবেন:** প্রতিটি লাইনের সিদ্ধান্ত: ঠিক করা হয়েছে (PR বা প্রকাশের তারিখ) / উদ্বোধনের পরে (কারণ)।
