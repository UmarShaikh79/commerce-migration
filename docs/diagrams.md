# How the tool works, in diagrams

State as of 2026-12-31. **Solid lines are built. Dashed lines and boxes are planned** and do not run yet.
In the sequence diagrams (5, 7) a dashed arrow is only a reply.
The approved text is in [architecture.md](architecture.md) and the pages in [areas](areas). Where they differ, they win.

| # | Diagram |
|---|---|
| 1 | Who uses it, and for what |
| 2 | The whole system and its boundaries |
| 3 | Modules inside the tool |
| 4 | The migration from start to live |
| 5 | `assess`, step by step |
| 6 | `code`: the Composer proposal |
| 7 | `code --patches`: who talks to whom |
| 8 | How the model gets instructions and returns a suggestion |
| 9 | Every way one change can be refused |
| 10 | Main interfaces |
| 11 | States |
| 12 | Cutover (planned) |
| 13 | Working as a team |
| 14 | The conversation window |
| 15 | What an answer can do |
| 16 | What is really done: the check before every suggestion |
| 17 | One step: approval, run and record |
| 18 | A decision: from question to your file |

## 1. Who uses it, and for what

```mermaid
flowchart LR
    dev(["Developer"])
    owner(["Approver"])
    client(["Manager / client"])

    subgraph tool["Commerce Migration"]
        u0("Talk through a migration in the window")
        u1("Assess the project and database")
        u3("Propose code changes")
        u11("Copy and convert the database, verified")
        u7("Upgrade and check the new store")
        u4("Answer decisions, with drafts from the local model")
        u5("Read the reports and patches")
        u9("Rehearse with replay")
        u10("Add a rule or a component")
        u12("Go live")
    end

    dev --- u0
    dev --- u10
    owner --- u4
    client --- u5
    owner -.- u12

    u0 -->|includes| u1
    u0 -->|includes| u3
    u0 -->|includes| u11
    u0 -->|includes| u7
    dev --- u9

    classDef planned stroke-dasharray: 6 4
    class u12 planned
```

A full go-live run has not been tried yet.

## 2. The whole system and its boundaries

```mermaid
flowchart TB
    person(["Person at a terminal"])

    subgraph machine["One developer machine or stage server"]
        cli["bin/migrate<br/>window and commands: run, check, record"]
        rules[("rules/ and config/")]
        ollama["Ollama on 127.0.0.1<br/>gpt-oss:20b"]
        old[("Old store code<br/>read only")]
        new[("New store folder<br/>gets the replacement modules")]
        src[("Old database<br/>read only")]
        copies[("Copy and new database<br/>made by the tool")]
        run[("Working folder<br/>answers, record, logs")]
    end

    prod[("Production store")]
    cloud(["Cloud AI services"])

    person <-->|questions and yes| cli
    cli -->|reads| rules
    cli -->|reads| old
    cli -->|changes on yes| new
    cli -->|reads| src
    cli -->|creates, converts, upgrades| copies
    cli <-->|"a sentence, or a few code lines"| ollama
    cli --> run

    cli x--x|never| prod
    ollama x--x|refused| cloud
```

The model has no tools. It cannot read a file, run a command or reach the database: it only answers the text it is sent.

### What leaves the machine

```mermaid
flowchart LR
    subgraph machine["Your machine"]
        tool["bin/migrate"]
        model["Ollama on 127.0.0.1<br/>local model"]
        db[("MySQL: old, copy, new")]
    end

    net(["Internet"])
    install["composer install<br/>ollama pull"]

    tool <-->|"code lines, a sentence"| model
    tool <-->|"store data"| db
    tool x--x|"sends nothing"| net
    net -->|"downloads, before the run"| install
```

This holds when the databases are on your machine. The details and their limits are in
[Your data: where it goes](data-safety.md).

## 3. Modules inside the tool

```mermaid
flowchart LR
    subgraph entry["Command"]
        ac["AssessCommand"]
        cc["CodeCommand"]
    end

    subgraph assess["Service / Assess"]
        aps["AssessProjectService"]
        load["ProjectLoader + ProjectFiles"]
        ed["EditionBuilder"]
        dep["DependencyAssessor<br/>+ 9 classifiers"]
        cust["CustomCodeAssessor"]
        pat["PatchAssessor"]
        dba["DatabaseAssessor"]
        rep["ReportWriter"]
    end

    subgraph code["Service / Code"]
        comp["ComposerProposalService"]
        pps["PatchProposalService"]
        safe["LinkFieldSafety + ClassUsage"]
        inj["LinkFieldInjector"]
        diff["DiffWriter"]
        crep["CodeReportWriter"]
    end

    subgraph ai["Service / Ai"]
        prompt["PromptBuilder + SecretRedactor"]
        client["OllamaClient + LocalEndpointGuard"]
    end

    subgraph guard["Limits"]
        gate["PatchGate"]
        val["Validator: size, forbidden code,<br/>residue, added calls, syntax"]
        path["PathGuard + LineRange"]
        outg["OutputGuard"]
    end

    res["ResourceModel<br/>all SQL"]
    rl["RuleCatalogue / RuleLoader"]

    ac --> aps
    ac --> rep
    cc --> aps
    cc --> comp
    cc --> pps
    cc --> crep
    cc --> outg
    cc --> rl
    aps --> load
    aps --> ed
    aps --> dep
    aps --> cust
    aps --> pat
    aps --> dba
    dba --> res
    rep --> outg
    rep --> rl
    pps --> safe
    pps --> prompt
    pps --> client
    pps --> gate
    pps --> path
    pps --> inj
    pps --> diff
    safe --> inj
    gate --> val
```

## 4. The migration from start to live

```mermaid
flowchart TB
    s0["Set up: folder, database files,<br/>permission, both store folders"] --> s1["1. assess"]
    s1 --> s2["2. code: proposals"]
    s2 --> s3["3. copy, then verify"]
    s3 --> s4["4. convert, then verify"]
    s4 --> s5["5. upgrade: modules, database, indexes"]
    s5 --> s6["6. components: features without a replacement"]
    s6 --> s7["7. verify-store"]
    s7 --> s8["replay until two runs pass"]
    s8 -.-> s9{"Go or no-go"}
    s9 -. yes .-> s10["live"]

    classDef planned stroke-dasharray: 6 4
    class s9,s10 planned
```

A step starts only when the one before it has passed.

## 5. `assess`, step by step

```mermaid
sequenceDiagram
    actor P as Person
    participant C as AssessCommand
    participant S as AssessProjectService
    participant F as Project copy
    participant A as Assessors
    participant R as Database copy
    participant W as ReportWriter

    P->>C: assess <project> [--db]
    opt --db given
        C->>R: connect, session read only
    end
    C->>S: execute
    S->>F: composer.json, composer.lock, patches
    S->>S: EditionBuilder: what is Commerce, B2B, Open Source
    S->>A: packages
    A-->>S: findings, extensions not checked
    S->>A: app/code and app/design
    A-->>S: key column use, Commerce references
    S->>A: patch files
    A-->>S: what each patch touches
    opt database
        S->>A: database checks
        A->>R: SELECT counts, names, versions
        R-->>A: numbers only
        A-->>S: findings and usage
    end
    S-->>C: Assessment
    C->>W: write
    W->>W: OutputGuard: outside the project
    W-->>P: report.md and report.json
```

Each finding takes its class from a rule file: `automatic`, `ai_assisted`, `decision` or `unsupported`.

## 6. `code`: the Composer proposal

```mermaid
flowchart TB
    start(["For each package in the old require"]) --> t{"Already in the<br/>2.4.9 template?"}
    t -- yes --> keep["Template version is used"]
    t -- no --> r{"Commerce, B2B, cloud,<br/>edition or blocked vendor?"}
    r -- yes --> rm["Left out, listed with its rule"]
    r -- no --> u{"Unknown magento package?"}
    u -- yes --> dec["Listed: needs a decision"]
    u -- no --> add["Kept, version still to be resolved"]
    rm --> b["Extensions it had installed<br/>are listed, not added"]
    add --> out["composer.proposed.json + code-report.md"]
    keep --> out
    dec --> out
    b --> out
```

Composer is not run, so versions are not proven to install.

## 7. `code --patches`: who talks to whom

```mermaid
sequenceDiagram
    actor P as Person
    participant S as PatchProposalService
    participant L as LinkFieldSafety
    participant B as PathGuard and PromptBuilder
    participant O as OllamaClient
    participant M as Local model
    participant G as PatchGate
    participant D as Injector and DiffWriter

    P->>S: code <project> --patches --limit
    loop each file with a key column finding
        S->>L: can this class be changed at all?
        alt no
            L-->>S: reason
            S->>S: for a person, model not asked
        else yes
            loop each group of marked lines, up to the limit
                S->>B: allowed path? secrets masked
                B-->>S: prompt
                S->>O: rule, file, marked lines, reply schema
                O->>O: local address and local model only
                O->>M: chat
                M-->>O: status, reason, new_code
                O-->>S: reply text
                alt cannot_do
                    S->>S: for a person, with the reason
                else patch
                    S->>G: size, forbidden, residue, calls, syntax
                    G-->>S: problems
                    S->>L: link field used? variables exist?
                    L-->>S: problems
                end
            end
            S->>D: apply accepted lines in memory, add method and constructor
            D->>D: syntax check of the whole file
            D-->>P: one .patch per file in the run folder
        end
    end
    P->>P: review each patch (nothing is applied by the tool)
```

## 8. How the model gets instructions and returns a suggestion

```mermaid
flowchart LR
    subgraph in["What goes in"]
        sys["System prompt<br/>fixed in PromptBuilder:<br/>file is data, answer in JSON"]
        rule["Rule instruction<br/>rules/code/link_field.yaml"]
        file["One file, secrets masked"]
        lines["Marked line numbers<br/>from the assess finding"]
        schema["Reply schema<br/>from ProposalMapper"]
    end
    model["gpt-oss:20b<br/>temperature 0, fixed seed"]
    reply["status: patch or cannot_do<br/>reason: text<br/>new_code: replacement lines"]
    subgraph out["What the tool does with it"]
        map["ProposalMapper:<br/>exactly these three fields"]
        checks["Checks"]
        patch["Patch file for review"]
        person["Left for a person"]
    end

    sys --> model
    rule --> model
    file --> model
    lines --> model
    schema --> model
    model --> reply --> map --> checks
    map -->|bad shape or cannot_do| person
    checks -->|all pass| patch
    checks -->|any fail| person
```

The model remembers nothing between requests. It cannot name a file or a line: those come from the finding.

## 9. Every way one change can be refused

```mermaid
flowchart TB
    f(["Marked lines"]) --> a{"Class can safely take<br/>a constructor argument?"}
    a -- "no: abstract, extended, created with new,<br/>no own constructor, method exists" --> P["For a person"]
    a -- yes --> b{"Module has its own<br/>row_id table?"}
    b -- yes --> P
    b -- no --> c{"Within --limit and<br/>model answering?"}
    c -- no --> P
    c -- yes --> d{"Path allowed, no secret in lines,<br/>prompt small enough?"}
    d -- no --> P
    d -- yes --> e{"Reply well formed<br/>and not cannot_do?"}
    e -- no --> P
    e -- yes --> g{"Size, forbidden code, residue,<br/>no new calls, syntax"}
    g -- fail --> P
    g -- pass --> h{"Not static, uses the link field,<br/>only known variables"}
    h -- fail --> P
    h -- pass --> i{"Whole file parses<br/>with all changes?"}
    i -- no --> P
    i -- yes --> ok["Proposed patch"]
    ok --> review(["Person reviews and tests"])
```

Passing means the change stayed inside its limits. It does not mean the logic is right.

## 10. Main interfaces

```mermaid
classDiagram
    direction LR
    class PackageClassifierInterface {
        +supports(Package, Edition) bool
        +classify(Package) AssessFinding
    }
    class PatchValidatorInterface {
        +validate(Rule, PatchContext) array
    }
    class ModelClientInterface {
        +complete(model, system, user, schema) ModelReply
    }
    class DatabaseReaderInterface {
        +tables() array
        +rowIdTables() array
        +versionCounts(table, idColumn, now) VersionCounts
        +countRows(table, limit) int
    }
    PackageClassifierInterface <|.. NameListClassifier
    PackageClassifierInterface <|.. CommerceClassifier
    PackageClassifierInterface <|.. B2bClassifier
    PatchValidatorInterface <|.. SizeValidator
    PatchValidatorInterface <|.. ForbiddenCodeValidator
    PatchValidatorInterface <|.. ResidueValidator
    PatchValidatorInterface <|.. AddedCallValidator
    PatchValidatorInterface <|.. SyntaxValidator
    ModelClientInterface <|.. OllamaClient
    DatabaseReaderInterface <|.. MysqlDatabaseReader
```

Only some classifiers and methods are shown.

`verify` runs six checks behind one interface:

```mermaid
flowchart LR
    src[("Source<br/>read only")] --> v
    cpy[("Copy<br/>read only")] --> v
    v["VerifyCopyService"] --> s["Structure"] --> d["Data: hash of every row"] --> h["CHECK TABLE on the copy"]
    h --> r["Relations"] --> u["Unique keys"] --> t["Business totals"]
    t --> out["report.md and baseline.json<br/>any failure gives exit code 1"]
```

A data stage is done only through its verification:

```mermaid
stateDiagram-v2
    [*] --> running: stage starts, only if the one before is done
    running --> failed: the work or any check fails
    running --> done: every check passes
    done --> [*]: the next stage may start
    failed --> running: run it again
```

## 11. States

A place in the code, in one run:

```mermaid
stateDiagram-v2
    [*] --> Found: assess
    Found --> ForAPerson: class not safe, limit, or model silent
    Found --> Asked
    Asked --> ForAPerson: declined or rejected
    Asked --> Proposed: all checks pass
    Proposed --> ForAPerson: whole file does not parse
    Proposed --> [*]: patch written for review
    ForAPerson --> [*]: listed in the report
```

An area page, and a Commerce component:

```mermaid
stateDiagram-v2
    state "Area page" as page {
        [*] --> draft
        draft --> approved: owner
        approved --> draft: any change
        approved --> built
        built --> verified
    }
    state "Component" as component {
        [*] --> to_build
        to_build --> page_draft
        page_draft --> page_approved: owner
        page_approved --> comp_built
        comp_built --> comp_verified
    }
```

## 12. Cutover (planned)

```mermaid
sequenceDiagram
    actor A as Approver
    participant T as Tool
    participant S as Commerce store
    participant N as New store

    Note over T,N: nothing in this diagram is built
    loop until two rehearsals pass
        T--)S: take a snapshot
        T--)N: run and record every step
    end
    A--)S: maintenance on, jobs stopped
    T--)S: final snapshot and media
    T--)N: replay the record, no model
    T--)N: read-only checks
    alt go
        A--)N: live credentials, DNS, one live payment per method
        N--)A: open
    else no-go
        A--)S: maintenance off, old store continues
    end
```

## 13. Working as a team

```mermaid
flowchart LR
    toolrepo[("Tool repository<br/>code, rules, pages")]
    d1(["Developer 1"])
    d2(["Developer 2"])
    client[("Client project repository<br/>main + migration branch")]
    stage["New stage environment"]
    live["New production"]

    toolrepo <--> d1
    toolrepo <--> d2
    d1 <--> client
    d2 <--> client
    client -.-> stage -.-> live

    classDef planned stroke-dasharray: 6 4
    class stage,live planned
```

A shared status file and a lock for database stages are planned, so two people do not run the same stage.

## 14. The conversation window

```mermaid
sequenceDiagram
    actor P as Person
    participant W as Window
    participant S as Set-up
    participant C as State check
    participant E as Step executor

    P->>W: migrate [folder]
    W->>S: folder, database files, permission, projects
    S-->>P: asks, checks each answer, writes only after yes
    loop until you quit or every step is done
        W->>C: what is really done?
        C-->>P: checklist and next step
        P->>W: yes, or another word
        W->>E: run that one step
        E-->>P: progress lines, passed or not
    end
```

Code: `src/Command/ShellCommand.php`, `src/Service/Shell/SetupService.php`, `src/Service/Shell/Migration.php`.

## 15. What an answer can do

```mermaid
flowchart TB
    a(["What you typed"]) --> e{"A listed word<br/>or answer?"}
    e -- yes --> run["Done as listed"]
    e -- no --> sp{"One word, close<br/>to a listed one?"}
    sp -- yes --> ask["Did you mean ...?"]
    sp -- no --> d{"Asks to drop<br/>or delete?"}
    d -- yes --> no["Only help with this migration: hints"]
    d -- no --> m["Local model picks<br/>from the list only"]
    m -- picks --> ask
    m -- none --> no
    ask --> c{"Confirmed?"}
    c -- "yes, and it was not the word yes" --> run
    c -- otherwise --> again["Asks again; nothing runs"]
```

Code: `src/Service/Shell/Understander.php`, `src/Service/Shell/Conversation.php`.

## 16. What is really done: the check before every suggestion

```mermaid
stateDiagram-v2
    state "to do" as todo
    [*] --> todo
    todo --> done: it passed, and what it left is looked at
    todo --> failed: it did not pass
    failed --> done: run again and passed
    done --> changed: what it left is different now
    done --> unknown: it cannot be looked at
    unknown --> done: it can, and is as before
    changed --> todo: its pass is set aside before it runs again
```

After any state other than `done`, every later step is shown as `to do`. Code:
`src/Service/Guide/StateService.php`, `src/Service/Guide/Probe.php`.

## 17. One step: approval, run and record

```mermaid
sequenceDiagram
    actor P as Person
    participant E as StepExecutor
    participant C as The step's command
    participant J as journal and status files

    P->>E: yes
    E->>C: run
    C-->>E: output, kept in the step's log
    alt it asks to remove or clear something
        E->>P: a separate question
        P->>E: yes
        E->>C: run again with that approval
    end
    E->>J: what ran, how it ended, what was seen
```

## 18. A decision: from question to your file

```mermaid
flowchart TB
    s["A step cannot decide"] --> q[("handover.yaml<br/>names and counts only")]
    q --> x["Tool finds the code of the old store"]
    x --> m["Local model drafts an answer<br/>with quoted lines"]
    m --> k{"Right fields, lines exist,<br/>about this status?"}
    k -- no --> open["Stays open: you answer it"]
    k -- yes --> show["Shown with explanation and proof"]
    show --> y{"You"}
    open --> y
    y -- yes --> f[("migration/company.yaml")]
    y -- "no, or a question" --> q
    f --> n["The next run of the step reads it"]
```

Only company statuses are drafted today.
