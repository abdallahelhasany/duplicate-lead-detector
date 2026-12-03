# Smart Duplicate Lead Detector

Finds duplicate leads that a plain equality check misses: the same company under Arabic and English names, the same phone written three ways, the same person behind two gmail addresses. Each suspected pair gets a score and the reasons behind it, a human confirms or rejects it, and every merge is audited.

Built with Laravel 13 and PHP 8.3. The demo runs on SQLite, and the migrations use only portable column types so they run on MySQL unchanged.

## What it does

- **Normalises before comparing**
  - Phones are reduced to their national significant part, so `+20 100 123 4567`, `01001234567`, `00201001234567` and `٠١٠٠١٢٣٤٥٦٧` are one number. Foreign numbers keep their country code and never collide with Egyptian ones. Short, empty or repeated-digit numbers produce no key, so they cannot create a false match.
  - Emails are lowercased, `+tag` is dropped, and for gmail the dots in the local part are ignored. A free-mail list (gmail, yahoo, hotmail, outlook, and others in `config/duplicates.php`) means a shared `gmail.com` is never evidence. A shared company domain is.
  - Company names lose legal forms and filler (`LLC`, `Co.`, `Ltd`, `ش.م.م`, `شركة`, `for`, `the`), the Arabic article, accents, tashkeel and letter variants. Common business words go through a small bilingual glossary (technology and تقنية share a key). Every other word is reduced to a consonant skeleton, so `Nour` and `نور` meet, and `Mohamed`, `Muhammad` and `محمد` meet.
- **Scores pairs with reasons.** Signals (same phone, same email, same company domain, similar company name, similar contact name) combine as `1 - product(1 - weight)`. Each reason is stored with its weight and similarity, for example `Same phone +0.90`, `Similar company name 0.93`. The default proposal threshold is 0.80, the fuzzy name threshold is 0.85, and both are inclusive. A score never exceeds 0.99, because only a human merge settles it.
- **Groups pairs into clusters** (connected components), so a lead that sits in several pairs appears in exactly one cluster.
- **Review queue.** A reviewer opens a pair, sees both records side by side and the reasons, then keeps one lead as survivor or rejects the pair. Rejected pairs are never proposed again, and a rejection of a lead carries over to the survivor when that lead is later merged.
- **Merge.** One survivor is kept. Fields it lacks are filled from the other lead, differing values become aliases on the survivor, and the aliases keep matching (the survivor still matches the loser's old phone). The loser is never deleted: it stays visible as "merged into" the survivor. Each merge writes an audit row with the user, the time, the score, the signals, a snapshot of the losing record and what was folded in. A merge is one transaction and is idempotent, so a double click returns the same audit entry.
- **CSV scan.** Paste or upload a CSV (comma, semicolon or tab separated, BOM, quoted fields, English or Arabic headings). Rows are saved under a source label and compared against everything already stored and against each other.
- **Stats.** Duplicates per source: how many surplus records each source contributes, and its duplicate rate.
- **Roles.** `admin` and `reviewer` can scan, merge and reject. `viewer` can read everything and change nothing. Policies enforce this; the buttons are hidden for viewers as well.

## How the matching is built

The matching code lives in `app/Matching` and has no database or framework dependency, so it is tested in isolation.

| Class | Job |
| --- | --- |
| `Normalizers\PhoneNormalizer`, `EmailNormalizer`, `CompanyNormalizer`, `PersonNameNormalizer`, `Transliterator`, `ArabicText` | Turn raw values into comparable keys |
| `LeadProfile` | One lead, normalised, including values folded in from merged leads |
| `PairScorer` | Scores two profiles and returns the reasons |
| `DuplicateFinder` | Buckets profiles by phone, email, domain and company word prefix, then scores only leads that share a bucket |
| `ClusterBuilder` | Connected components over pairs |

The database side is in `app/Services` (`LeadProfiler`, `LeadRegistrar`, `DuplicateDetector`, `ClusterService`, `SourceStats`, `CsvLeadParser`) and `app/Actions` (`MergeLeads`, `RejectPair`, `ScanCsv`). Controllers are thin, input goes through Form Requests, and authorisation goes through policies.

### Known limits

- Fuzzy matching is on a phonetic skeleton and a small glossary, not a language model. Words outside the glossary match only when their consonants line up. Names in other scripts (Chinese, Cyrillic) produce no company key.
- Different spellings of a place name that are not transliterations (Cairo and القاهرة are in the glossary, others are not) will not match until added.
- A shared company name is strong evidence by design (0.95). Two contacts at the same company can be flagged, and the reviewer rejects them. Rejections are remembered.
- Candidate generation is bucketed, which is fast for thousands of leads, but the detector loads all active leads into memory for each scan.

## Run it

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Open http://127.0.0.1:8000 and sign in with one of the demo accounts (all use the password `password`; they exist only in the seeded demo database):

| Account | Role |
| --- | --- |
| `admin@example.test` | admin |
| `reviewer@example.test` | reviewer |
| `viewer@example.test` | viewer |

The seeder loads 20 messy leads from four sources with Arabic and English company names, three phone formats, gmail dot and plus addresses, two different gmail users that must not merge, and short phone numbers that must not match.

For MySQL, set `DB_CONNECTION=mysql` and the `DB_*` variables, then run `php artisan migrate --seed`.

## Settings

`config/duplicates.php` holds the thresholds, signal weights, the minimum phone length, the home country code and the free-mail list. `DUPLICATES_THRESHOLD` and `DUPLICATES_NAME_THRESHOLD` can be set in `.env`.

## Tests

```bash
php artisan test
```

77 feature tests cover the normalisers (the three Egyptian phone formats, gmail folding, free-mail domains, Arabic and English company variants), the scorer and finder directly with explicit fixtures (scores, both threshold boundaries, no false match on a shared gmail domain or a short phone), clusters (a lead is never in two clusters), detection against the database, rejected pairs staying rejected, merge behaviour (single survivor, loser auditable, transactional, idempotent, alias folding, rejection carry-over), the CSV scan, role permissions and the themed error pages.

## Credit

Abdallah Elhasany | عبدالله الحسني
