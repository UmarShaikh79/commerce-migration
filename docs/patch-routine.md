# Keeping the new store patched

The rules behind this are in [page 9](areas/09-security-patches.md), section 7. This is the routine to follow.

One named person does it. Write the name here, in the client project's copy of this page.

## When
- Every time Adobe publishes a security bulletin, within a week. At once when the bulletin says it is being exploited.
- After every `composer install` on any environment, because it puts the unpatched code back.
- On the day of each rehearsal and of the cutover.

## Steps
1. Read the [security bulletins](https://helpx.adobe.com/security/products/magento.html).
2. Download the Open Source (`CE`) patch files, and any separate hotfix the bulletin names, into one folder.
   Keep the older files of the same release in it.
3. Check the store: `bin/migrate security <store> --patches=<folder>`
4. On staging, apply what is missing: `bin/migrate security <store> --patches=<folder> --apply`
5. Run `composer audit`. Update each library that has an allowed fix, then repeat step 3.
6. Test the store: sign in, search, cart, checkout, one order and one refund.
7. Deploy, then repeat step 3 on the live store.
8. Do what else the bulletin asks, such as changing the encryption key or passwords.

## Results of step 3

| Result | What to do |
|---|---|
| `applied` | Nothing |
| `missing` | Apply it (step 4) |
| `does not fit` | A developer checks the release and the patch before going on |
| `not installed` | Nothing; the store does not have that package |

The check covers only the files in the folder. A passing run does not mean there is no newer bulletin.

## Extensions
Watch the vendors of installed extensions the same way, and update them on staging first.
