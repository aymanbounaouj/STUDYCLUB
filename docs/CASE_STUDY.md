# STUDYCLUB engineering case study

**Ayman Bounaouj — Project Creator & Product Owner**

**Problem.** Clubs within an educational institution need a shared place to coordinate events, manage applications, and delegate day-to-day decisions to the right people.

**Requirements.** Use one installation per institution, cover three distinct account roles, retain auditable application decisions and membership history, support three languages, and keep the operating and recovery process understandable to an institutional administrator.

**Architecture.** Native PHP routes render HTML and use MariaDB over PDO. Role and resource checks stay near route and write boundaries. Shared helpers handle session transport, CSRF, escaping and localization. The local asset system minimizes runtime supply-chain requests.

**Implementation.** Database constraints enforce unique application and membership relationships. Transactional account and membership services preserve audit history and revocation guarantees. A generated column plus unique index protects normalized club names under concurrent writes. Bootstrap and configuration keep institution identity separate from product attribution.

**Verification.** Frozen RC12 and the publication draft have different evidence. RC12's historical 4,119-check technical scope had no outstanding failed assertions after targeted reruns. The original Firefox anomaly was not reproduced and the cause remains unknown. Controlled form trials passed, while some Firefox visual-focus observations and nine keyboard drawer cases remained inconclusive. Formal human acceptance remains open.

**Limitations and lessons.** Machine reachability checks verify one part of accessibility. Visual focus, real devices and assistive-technology interaction need appropriate direct evidence. Separate application health from host and recovery acceptance. A frozen engineering package also needs a distinct rights and privacy review before publication.
