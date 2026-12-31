# 36. How the local model talks to you

Status: **approved** (2026-12-30). Follows [page 34](34-handover-and-model-drafts.md). 

## 1. Scope

Today `draft` prints one line per question, and `approve` shows values and quoted code with no explanation. You
have to read the code to understand why.

In: every answer explained in simple English with bullet points, and follow-up questions while you approve.
Out: the model deciding, writing or changing anything, and open chat about any topic.

## 2. What you see

An example with an invented store:

```
company.status.7 – "On hold"

In short
  • Users of this company can log in.
  • They cannot place orders.

Why
  • The list of statuses calls number 7 "On hold".
  • Login lets through 1, 5 and 7.
  • Checkout lets through 1 and 5 only. So 7 cannot order.

Not sure about
  • Orders made by an admin for this company. I did not see that code.

Proof (lines copied from your code)
  • app/code/Shop/Company/Model/Status.php:41
  • app/code/Shop/Company/Plugin/Checkout.php:88

Your choice
  • yes     save this answer
  • no      reject it
  • change  give your own values
  • or type a question, for example: why can they not order?
```

## 3. Writing rules

| Rule | Limit |
|---|---|
| Everyday words; a technical word is explained the first time | — |
| One idea in each bullet | at most 20 words |
| Bullets under one heading | at most 5 |
| Says plainly what it did not see | always shown, also when it is "nothing" |
| Never claims it checked, ran or tested anything | — |

## 4. Who makes the layout

- The model returns short sentences in fixed fields: in short, why, not sure.
- **The tool draws the headings and bullets.** So every answer looks the same.
- Proof and choices come from code, never from the model's words.
- Too long a sentence or too many bullets: the answer is still kept, the extra is cut and marked as cut.
- The checks of page 34 stay. A good explanation never rescues a draft that fails them.

## 5. Asking questions

- In `approve`, type a question instead of `yes` or `no`.
- The model gets the same code lines, its draft and your question. Nothing else.
- It answers in the same shape, with proof. A line it cannot quote exactly is reported as "no proof found".
- **A question never changes the draft.** Only you do, with `change`.
- Each question stands alone, because the model can hold little text at once.
- Questions and answers are kept next to the draft.

## 6. While it works

A follow-up or a draft takes one to two minutes on a 16 GB machine. The tool says what it is doing:
`Reading 5 files… asking the model (question 2 of 6)…`

## 7. Verification

- Unit tests: layout, the limits of section 3, a question leaves the draft unchanged, a false quote is reported.
- Trial on the same store as page 34: a person reads the six explanations and says whether each is clear and
  matches the code.

## Rules

| Finding | Rule | Action | Class |
|---|---|---|---|
| A draft or a follow-up is shown | `custom.handover.explain` | Explain in short simple bullets drawn by the tool, with proof from code | `automatic` |

## 8. Decisions

| # | Question | Proposed |
|---|---|---|
| 1 | What does "interactive" mean? | Follow-up questions inside `approve`. No separate chat |
| 2 | Where does this style apply? | `draft` and `approve` now; the reasons shown by `code` later |
| 3 | May the model suggest what to do? | No. It explains; the tool lists the choices |
| 4 | Language | Simple English only |

## Change log

- 2026-12-30: drafted at the owner's request.
- 2026-12-30: approved by the owner.
- 2026-12-30: built. To be reviewed: every follow-up uses the model named in the draft, and the progress line
  names the question, not the number of files.
