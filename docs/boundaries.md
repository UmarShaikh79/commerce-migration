# AI boundaries (as built)

| Boundary | Where |
|---|---|
| Only a loopback Ollama address; cloud and remotely served models refused | `Service/Ai/LocalEndpointGuard` |
| Model receives a rule, one file and the marked lines; no tools | `Service/Ai/PromptBuilder`, `OllamaClient` |
| Earlier rejections are added to a request as data; they never skip a check | `Service/Code/FailureMemory` |
| Only a change a person merged and confirmed is reused, and only for the same file | `Command/RememberCommand` |
| The memory file is never taken from a patches folder or written inside the project | `Service/Code/MemoryLocator` |
| Secrets masked; a secret in the marked lines sends the case to a person | `Service/Ai/SecretRedactor` |
| Model returns only status, reason, new_code. It cannot name a file or a line | `Mapper/ProposalMapper` |
| Only files matching the rule, no traversal or symlinks | `Service/Patch/PathGuard` |
| Only the marked lines can change | `Service/Patch/LineRange` |
| Line and size limit; empty replacement (deletion) refused | `Validator/SizeValidator` |
| New shell, eval, include, network, file, raw SQL or ObjectManager use refused | `Validator/ForbiddenCodeValidator` |
| Staging or Commerce references must be gone | `Validator/ResidueValidator` |
| A change may not add a call or `new` that the lines did not have | `Validator/AddedCallValidator` |
| Patched file must parse | `Validator/SyntaxValidator` |
| Classes that cannot safely get a new constructor argument are never sent | `Service/Code/LinkFieldSafety` |
| A change may only use variables its function already has | `Service/Code/LinkFieldSafety` |
| The model adds no structure: the tool writes the new method and constructor argument | `Service/Code/LinkFieldInjector` |
| A fix may not empty or rename the method, drop a parameter or a call, or hide the error | `Validator/MethodIntactValidator` |
| `build` changes one method of the new project's own code for an error, and undoes it unless the step gets past | `Service/Build/CompileFixer`, `MagentoStepService` |
| Nothing is written inside the project; patches go to a run folder | `Service/OutputGuard` |
| A typed sentence can only become words from the list, confirmed by the person | `Service/Shell/Understander` |
| A request to drop or delete gets no word; a suggested yes is not a yes | `Service/Shell/Understander`, `Conversation` |
| The next step is chosen by code, in a fixed order | `Service/Guide/StateService` |
| A draft must quote lines that exist and are about the question | `Service/Handover/DraftCheck` |
| An explanation is cut to short bullets; control characters are removed | `Service/Handover/ExplanationLimits` |
| A draft is written to the project only when a person accepts it | `Command/ApproveCommand` |
| A test copy run by the tool cannot connect to other machines (macOS) | `Service/Safety/NetworkBlock` |

## Measuring the model step

[Evals](../evals/README.md) run made-up cases through `code --patches` and run the result. Use them after changing
a rule, the prompt, a check or the model. See also [Your data: where it goes](data-safety.md).

## Limits

- The checks control where and what the model may change, not whether the logic is right.
  A wrong patch can pass every check, so approval of each patch stays mandatory.
- The forbidden-code check is a block list. It cannot catch every way to do something risky.
- `OllamaClient` asks for schema-constrained output. Ollama's MLX runner (used by `qwen3.5:9b` here) rejects that,
  so the request is repeated without it. `ProposalMapper` validates the reply either way.
- Secret masking is pattern based. Do not rely on it for files that are known to hold secrets; rules must not allow them.

## Not built yet

An audit log of every model request, Magento coding standard, PHPStan and DI compile gates on patches, and an
offline check for the whole run.
