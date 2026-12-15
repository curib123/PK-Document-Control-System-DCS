"""Script, display copy and control names. Each cue is voiced and timed separately."""
chapters = []
scenes = []


def chapter(name, section='Getting started', key=None):
    chapters.append(dict(name=name, section=section, key=key, index=len(chapters)+1))


def scene(style, title, *cues, screen=None):
    scenes.append(dict(chapter=chapters[-1], title=title, style=style, screen=screen,
                       cues=[dict(mark=mark, label=label, speech=words) for mark, label, words in cues]))


def show(screen, title, *cues):
    scene('ui', title, *cues, screen=screen)


def sample(key, title):
    chapter(title, 'Practice requests', key)


def review(title, speech):
    key = chapters[-1]['key']
    show(key + '-review', title, ('approve', 'Review request  /  Approve', speech))


def result(title, speech):
    scene('result', title, ('done', 'My Requests', speech))


chapter('Administrator sign-in')
scene('intro', 'PK Document Control',
      ('doc', 'A guided walkthrough', 'A delivery arrives with a packing guide, a signed slip and a paper log.'),
      ('flow', '4 document types  /  13 requests', 'Where does each one go? Let’s follow them through P K Document Control.'))
show('signin', 'Sign in as administrator',
     ('username', 'Administrator username', 'Open the sign-in page. Enter the username for your administrator account.'),
     ('password', 'Private password', 'Enter your password. Keep it private, even during training.'),
     ('signin', 'Sign In', 'Select Sign In. The overview opens with the tools your account can use.'))
show('overview', 'Read the overview',
     ('tasks', 'Pending approvals', 'View tasks takes you straight to work waiting for your decision.'),
     ('types', 'Document register', 'The document register counts the records you can see. Select a type to open its list.'))

chapter('Roles & Permissions')
show('menu', 'Set the rules first',
     ('admin', 'System Administration', 'Under System Administration, open Roles and Permissions. A role groups actions that people can perform.'))
show('roles-page', 'Choose a role',
     ('edit', 'Edit an existing role', 'Editing a shared role affects everyone who has it. First check who needs the change.'),
     ('add', 'Add Role', 'For this exercise, select Add Role. Only one staff member needs extra scan permissions.'))
show('admin-role', 'Name the role',
     ('name', 'Scan Editor', 'Name the role Scan Editor. This is an extra role for our example.'),
     ('active', 'Active role', 'Keep Active role selected so its permissions can apply.'))
show('admin-scan', 'Allow two actions',
     ('update', 'Request Update', 'Under Scanned Documents, select Request Update to let the user propose a correction.'),
     ('delete', 'Request Deletion', 'Select Request Deletion as well. Leave Dispose off, then save and confirm the role.'))
scene('roles', 'What changes for Josephine?',
      ('staff', 'Staff', 'Her Staff role already allows viewing and uploading scans.'),
      ('editor', 'Scan Editor', 'The extra role adds two requests. Both still need approval, and record access still applies.'))

chapter('User accounts')
show('users-page', 'Create an account',
     ('add', 'User Management  /  Add User', 'Open User Management and select Add User. We’ll set up Mia, a receiving clerk.'))
show('admin-new', 'Enter user details',
     ('name', 'First and last name', 'Enter Mia’s first and last names. The middle name is optional.'),
     ('username', 'Unique username', 'Give her a unique username and enter her position title.'))
show('admin-new', 'Connect the reviewer',
     ('role', 'Primary role  /  Staff', 'Choose Staff as the primary role. Add other roles only when needed.'),
     ('leader', 'Leader  /  Arnel', 'Choose Arnel as Leader. He is also Staff, and receives her Noted By tasks.'),
     ('save', 'Save User', 'Save and confirm. Give Mia the one-time password through a private channel.'))
show('first-password', 'First sign-in',
     ('current', 'Temporary password', 'On her first sign-in, Mia enters the temporary password again.'),
     ('new', 'New password', 'She chooses a different password longer than eight characters, up to seventy-two bytes.'),
     ('save', 'Set permanent password', 'She enters it again to confirm, then selects Set permanent password.'))
show('admin-staff', 'Assign the extra role',
     ('leader', 'Edit  /  Josephine Dagum', 'Now open Josephine’s account with Edit. Her leader is also Arnel.'),
     ('roles', 'Staff + Scan Editor', 'Keep Staff selected and add Scan Editor under Assigned roles.'),
     ('save', 'Save User', 'Save and confirm. We’ll use Josephine’s account for all thirteen examples.'))

chapter('Four document types', 'Documents')
scene('types', 'Which register fits?',
      ('paper', 'Hardcopy', 'Use Hardcopy for a physical original. The important questions are who holds it and where it is.'),
      ('file', 'Softcopy', 'A Softcopy is a controlled digital document, such as an internal receiving checklist.'),
      ('scan', 'Scanned', 'Scanned stores evidence captured from paper, like a signed delivery slip.'),
      ('globe', 'External', 'External holds documents issued outside the organization, such as a supplier’s packing guide.'))
show('hc-view', 'Follow the paper',
     ('holder', 'Current Holder', 'In Hardcopy Documents, open View. Check the current holder before arranging a move.'),
     ('history', 'Transfer History', 'Read the transfer history to see who handed the paper over and who received it.'))
show('view-files', 'Find the right issue',
     ('files', 'Document Files', 'In Softcopy Documents, open View, then Document Files. Check which revision is current.'),
     ('previous', 'Earlier files', 'Use the earlier files for comparison. Use the current approved issue for work.'))
show('scan-view', 'Keep signed evidence',
     ('retention', 'Time Remaining', 'In Scanned Documents, check the folder, description and remaining retention time.'),
     ('files', 'Approved Files', 'Open Approved Files to verify the signed copy is legible and complete.'))
show('ext-register', 'Identify the source',
     ('download', 'External Documents', 'For a supplier reference, match the title and revision before downloading the approved file.'))

chapter('My Requests', 'Requests & reviews')
show('req-register', 'Follow your own work',
     ('category', 'Filter by category', 'My Requests lists what you started. Narrow the list by category, action, status or period.'),
     ('new', 'New Request', 'To start one, select New Request.'))
show('req-picker', 'Choose an action',
     ('action', 'Request Action', 'Pick the action that matches your goal. The form changes with your selection.'),
     ('draft', 'Save Draft', 'If something is missing, Save Draft keeps your work out of the approval queue.'),
     ('submit', 'Submit Request', 'When the form and files are ready, select Submit Request and confirm.'))
show('req-draft', 'Resume a draft',
     ('edit', 'Edit', 'Filter by Draft. Select Edit to complete the details.'),
     ('submit', 'Submit', 'Submit starts the workflow. Cancel closes a draft you no longer need.'))
show('req-timeline', 'Find the next reviewer',
     ('tab', 'Approval Process Timeline', 'Open View and choose Approval Process Timeline to see the active step and who acts next.'))
show('req-log', 'Read the history',
     ('tab', 'Workflow Activity Log', 'The Workflow Activity Log shows past decisions, remarks and times. Use the reference to follow one request.'))

chapter('My Tasks', 'Requests & reviews')
show('task-register', 'Act on assigned work',
     ('review', 'Review request', 'My Tasks shows work assigned to you. Open Review request for a pending decision.'),
     ('dispatch', 'Dispatch', 'Dispatch and Accept are for physical transfers. We’ll perform both in the handoff example.'))
show('task-review', 'Check the evidence',
     ('file', 'Document File', 'As Arnel, check the requester, reason and proposed file. Open the file to verify its contents.'),
     ('timeline', 'Approval Process Timeline', 'Check your place in the route before making a decision.'))
show('task-review', 'Make a decision',
     ('approve', 'Approve', 'Approve and confirm when the request is correct. It advances to the next step.'),
     ('return', 'Return', 'Return sends it back for correction. A later reviewer sends it to the preceding step.'),
     ('reject', 'Reject', 'Reject ends the request without applying the change. Explain the decision in a remark.'))
show('task-return', 'Ask for a correction',
     ('remark', 'Write a specific remark', 'For example, Arnel asks for the signed version and selects Continue.'))
show('req-returned', 'Fix and resubmit',
     ('status', 'Returned', 'A return at the first step goes back to Josephine. She finds it under Returned.'),
     ('edit', 'Edit', 'She reads the remark, selects Edit, replaces the attachment and submits again.'))

chapter('Workflow Builder', 'Administration')
show('workflows-page', 'Open the route',
     ('search', 'Find Softcopy Create', 'Back as administrator, open Workflow Builder. Search for Softcopy Create.'),
     ('steps', 'Step Actions', 'Open Step Actions to inspect the published route for this request type.'))
show('workflow-modal', 'Start a new version',
     ('version', 'Published default', 'The published default controls new submissions. Check the version before editing.'),
     ('clone', 'Create Next Draft', 'Choose Create Next Draft and confirm. Reopen Step Actions and select the draft.'))
show('workflow-draft', 'Arrange the reviews',
     ('edit', 'Edit the step', 'Use Edit to inspect who receives a step.'),
     ('move', 'Move Up or Move Down', 'Use the move buttons to change the order. In this example, keep the leader first.'))
show('workflow-step', 'Choose an approver',
     ('type', 'Approver Type', 'A step can go to a role, a named user, the requester or the requester’s leader.'),
     ('role', 'Approver Role', 'For the second step, keep Plant Manager. Check that the role has an active member.'),
     ('save', 'Save Step', 'If you make changes, select Save Step. Use Add Approval Step for additional reviews.'))
show('workflow-publish', 'Protect the file',
     ('lock', 'Document-locking approver', 'Here, manager approval locks the proposed file. Save Approver records that choice.'),
     ('final', 'Final controlled file', 'Document Control comes later and uploads the final copy. The final step must follow the lock.'))
show('workflow-publish', 'Publish the route',
     ('publish', 'Validate & Publish', 'Select Validate and Publish, then confirm. New requests use this version. Existing submissions keep their original timeline.'))
scene('route', 'Who reviews the checklist?',
      ('leader', 'Arnel', 'Arnel receives the first review as Josephine’s leader.'),
      ('manager', 'Dennis', 'Dennis reviews the proposed document as Plant Manager.'),
      ('controller', 'Nova', 'Nova completes the controlled file. Your published route may differ, so check the timeline.'))


sample('softcopy_create', 'Create Softcopy Document')
show('softcopy_create', 'Start a checklist',
     ('action', 'Create Softcopy Document', 'As Josephine, open My Requests, choose New Request, then Create Softcopy Document.'),
     ('reqSubject', 'Subject / Reason', 'Explain why you need it. Here, we want to standardize delivery checks.'),
     ('reqTitle', 'Receiving Checklist', 'Name the proposed document Receiving Checklist.'))
show('softcopy_create', 'Send the proposal',
     ('reqCategory', 'Quality Procedures', 'Choose Quality Procedures. The number preview shows QP-002. Leave the series option off for this new number.'),
     ('revisionFile', 'Attach the proposal', 'Attach the proposed checklist. Verify the filename before you submit.'),
     ('submit', 'Submit Request', 'Select Submit Request.'))
show('send', 'Confirm submission',
     ('confirm', 'Confirm', 'Read the message and confirm. This sends the proposal into the published workflow.'))
show('demo-timeline', 'Track the submission',
     ('timeline', 'My Requests  /  View', 'Open the request and check the timeline. The first review belongs to Arnel.'))
review('Review the proposal', 'In My Tasks, Arnel opens Review request, reads the checklist and selects Approve.')
show('noted', 'Record the decision',
     ('confirm', 'Confirm approval', 'Arnel confirms. Dennis then approves as Plant Manager, locking the proposed file.'))
show('final-softcopy_create', 'Issue the final file',
     ('download', 'Download locked file', 'When Nova selects Approve, she downloads the locked file and prepares the final version.'),
     ('file', 'Upload the edited copy', 'She selects the edited copy here. Check that it is the correct issue.'),
     ('save', 'Continue', 'Continue completes the approval and places the final file on the document.'))
result('Checklist issued', 'Josephine sees Completed in My Requests. The first approved issue is now in Softcopy Documents.')

sample('softcopy_revision_template', 'Request Template for Revision')
show('softcopy_revision_template', 'Ask for an editable copy',
     ('action', 'Request Template for Revision', 'To prepare a change, choose Request Template for Revision.'),
     ('reqSoftcopy', 'QP-002  /  Receiving Checklist', 'Enter the reason and select the existing checklist. Verify its number.'),
     ('submit', 'Submit Request', 'Submit and confirm. A template request leaves the approved document unchanged.'))
review('Check the source', 'Nova checks the selected document and approves the template request in My Tasks.')
show('approve-template', 'Share the template',
     ('file', 'Editable file', 'Attach an editable Word, Excel or text file. Our example uses a text file.'),
     ('expiry', 'Download expiry', 'Set the last day Josephine may download it, in Philippine time.'),
     ('save', 'Upload and Approve', 'Select Upload and Approve. Only the requester receives the download.'))
result('Template ready', 'The status is Approved. Josephine selects Download Template before expiry and edits her copy.')

sample('softcopy_revise', 'Revise Softcopy Document')
show('softcopy_revise', 'Change an existing issue',
     ('action', 'Revise Softcopy Document', 'Now choose Revise Softcopy Document. Explain the change, adding a seal check.'),
     ('reqSoftcopy', 'Choose QP-002', 'Choose the existing Receiving Checklist to keep its history together.'),
     ('revisionPages', 'Title and page count', 'Check the proposed title and enter the page count. Our revision has one page.'))
show('softcopy_revise', 'Attach the revision',
     ('revisionFile', 'Revised checklist', 'Choose the revised document. Check that the new seal instruction appears in this file.'),
     ('submit', 'Submit Request', 'Submit and confirm to start the revision review.'))
review('Compare the change', 'Arnel checks the change. Dennis approves and locks the proposal for Document Control.')
show('final-softcopy_revise', 'Publish the revision',
     ('download', 'Download the locked proposal', 'Nova downloads that proposal and makes the final edits.'),
     ('file', 'Final edited file', 'She uploads the final revision and selects Continue.'))
result('Revision complete', 'The same checklist now points to the second issue. Check Document Files to compare versions.')

sample('external_create', 'Create External Document')
show('external_create', 'Register a supplier file',
     ('action', 'Create External Document', 'The packing guide came from a supplier. Select Create External Document and enter the reason.'),
     ('externalRequestTitle', 'Supplier Packing Guide', 'Enter the supplier’s document title.'),
     ('externalRequestNumber', 'Reference  /  SUP-42', 'Copy the supplier’s reference, SUP-42, into Document Number.'))
show('external_create', 'File the supplied issue',
     ('externalRequestCategory', 'Supplier References', 'Choose Supplier References. Include the subsidiary when it applies.'),
     ('externalRequestAttachment', 'Original supplier file', 'Attach the supplier’s original issue. Check each filename if you add several files.'),
     ('submit', 'Submit Request', 'Submit and confirm the request.'))
review('Verify the source', 'Arnel checks the source, Dennis locks the eligible file, and Nova completes the review.')
result('Packing guide registered', 'The new external record is active. Its locked file remains available to read, but cannot be replaced.')

sample('external_revise', 'Revise External Document')
show('external_revise', 'Choose an unlocked record',
     ('action', 'Revise External Document', 'For a replacement issue, choose Revise External Document and explain what changed.'),
     ('reqExternal', 'Sample Supplier Reference', 'Locked copies cannot be revised. Here we select a different, unlocked supplier reference.'),
     ('externalRequestNumber', 'Reference  /  REF-13', 'Check the title, REF-13 and the category against the new issue.'))
show('external_revise', 'Replace the supplier issue',
     ('externalRequestAttachment', 'Updated file', 'Attach issue two of the reference. Include all files needed for the new issue.'),
     ('submit', 'Submit Request', 'Submit and confirm. Keep the same record so the previous issue stays in its history.'))
review('Verify the replacement', 'The leader, manager and Document Control review the replacement against the existing reference.')
result('Supplier issue updated', 'The request is Completed. The active reference now points to the second revision.')

sample('scanned_category_create', 'Create Scanned Category')
show('scanned_category_create', 'Request a folder',
     ('action', 'Create Scanned Category', 'Before filing our signed slips, choose Create Scanned Category and explain why the folder is needed.'),
     ('scanTitle', 'Receiving Records', 'Name the new folder Receiving Records.'),
     ('scanParent', 'Approved parent', 'Select Sample Scanned Records as its parent. Submit and confirm.'))
review('Check the folder path', 'Nova checks the parent and makes sure there is no duplicate folder before approving.')
result('Folder available', 'After approval, the new folder is allocated to Josephine. She can now select it for uploads.')

sample('scanned_create', 'Upload Scanned Document')
show('scanned_create', 'File a signed slip',
     ('action', 'Upload Scanned Document', 'Choose Upload Scanned Document. State why the record is being filed.'),
     ('scanTitle', 'Signed Delivery Slip', 'Name the record Signed Delivery Slip. Add a short description, such as delivery forty-two.'),
     ('scanCategory', 'Receiving Records', 'Choose the approved Receiving Records folder.'))
show('scanned_create-bottom', 'Set the retention dates',
     ('scanRetentionStart', 'Start and end dates', 'Enter both dates using the applicable retention schedule. One year is just our training example.'),
     ('scanFiles', 'Signed copy', 'Attach the scan. Check that the signature and all pages are readable.'),
     ('submit', 'Submit Request', 'Submit and confirm the upload.'))
review('Check the evidence', 'Nova inspects the attachments, folder and retention dates, then approves the upload.')
result('Signed copy filed', 'Open Scanned Documents and check Approved Files. The signed slip is in Receiving Records.')

sample('scanned_update', 'Update Scanned Document')
show('scan-register', 'Correct a scan record',
     ('update', 'Scanned Documents  /  Update', 'Select Update beside the scan, or choose Update Scanned Document in New Request.'))
show('scanned_update', 'Keep the original scan',
     ('scanDocument', 'Signed Delivery Slip', 'Check that the selected record is the signed slip. Explain the correction in Subject.'),
     ('scanDescription', 'Correct the description', 'Add the receiving desk to the description. Leave replacement files empty to keep the original scan.'),
     ('submit', 'Submit Request', 'Submit and confirm this metadata change.'))
review('Compare the details', 'Nova checks that only the description needs changing and approves the request.')
result('Description corrected', 'The description now mentions the receiving desk. The existing approved attachment remains in place.')

sample('scanned_delete', 'Delete Scanned Document')
show('scan-register', 'Request removal',
     ('remove', 'Scanned Documents  /  Remove', 'For a verified duplicate, choose Remove. This starts a deletion request. Dispose is a separate direct action.'))
show('scanned_delete', 'Identify the duplicate',
     ('scanDocument', 'Verify the record', 'Choose Delete Scanned Document from New Request, or check the record preselected by Remove.'),
     ('scannedRequestSubject', 'Reason for removal', 'Explain why this copy is a duplicate. Verify that the correct original is retained.'),
     ('submit', 'Submit Request', 'Submit and confirm. The scan remains active while approval is pending.'))
review('Review the removal', 'Document Control verifies the reason and the selected record before approving the removal.')
result('Deletion approved', 'The record leaves the active list. Use the Deleted after approval filter to find it again.')

sample('transfer', 'Transfer Hardcopy Document')
show('transfer', 'Move a paper original',
     ('action', 'Transfer Hardcopy Document', 'Select Transfer Hardcopy Document for a physical handoff.'),
     ('transferSource', 'Receiving Log', 'Choose Receiving Log and verify the current holder and original location. Josephine holds it in Cabinet A.'))
show('transfer-bottom', 'Choose the destination',
     ('transfer-location', 'Records Cabinet B', 'Choose Cabinet B as the destination. Check the area and section filled from that location.'),
     ('transferRecipient', 'Receiving user  /  Arnel', 'Select Arnel as the receiving user and explain the move.'),
     ('submit', 'Submit Request', 'Submit and confirm. Approval and physical receipt are two separate stages.'))
review('Authorize the move', 'Dennis and Nova approve. Josephine confirms as requester in My Tasks. The handoff is now ready.')
show('move-Dispatch', 'Dispatch the log',
     ('confirm', 'Josephine  /  Dispatch', 'When releasing the paper, Josephine chooses Dispatch in My Tasks and confirms. The log is now in transit.'))
show('move-Accept', 'Confirm physical receipt',
     ('confirm', 'Arnel  /  Accept', 'After checking the actual log, Arnel selects Accept in My Tasks and confirms receipt.'))
result('Custody transferred', 'The request is Completed. Arnel is now the holder and Cabinet B is the recorded location.')

sample('access', 'Request Document Access')
show('access', 'Ask for temporary access',
     ('action', 'Request Document Access', 'For a short review, choose Request Document Access. Enter the purpose and choose the document type.'),
     ('accessRequestSoftcopy', 'QP-001  /  Quality procedure', 'Choose the sample quality procedure from the Softcopy list.'),
     ('recipient', 'Recipient  /  Josephine', 'The request is for the signed-in user. Josephine’s name is already filled in.'))
show('access', 'Set the end date',
     ('accessRequestExpires', 'Future expiry date', 'Choose a future expiry date. Josephine needs thirty days for this review.'),
     ('submit', 'Submit Request', 'Check the period, then submit and confirm.'))
review('Approve limited access', 'Dennis and Nova review the purpose and the end date. Josephine completes requester confirmation in My Tasks.')
result('Temporary access granted', 'Josephine can now open the procedure through that date. This grant has an expiry.')

sample('assignment', 'Request Document Assignment')
show('assignment', 'Take responsibility',
     ('action', 'Request Document Assignment', 'Josephine now maintains the procedure. For ongoing responsibility, she chooses Request Document Assignment.'),
     ('accessRequestSoftcopy', 'Select QP-001', 'Explain the responsibility. Choose Softcopy and select the same quality procedure.'),
     ('recipient', 'Assigned to you', 'Verify your own name. There is no expiry field. Submit and confirm.'))
review('Confirm responsibility', 'Dennis and Nova approve first. For assignment, Arnel gives the final confirmation as Josephine’s leader.')
result('Assignment active', 'The procedure is assigned to Josephine. A hardcopy assignment would change its recorded holder.')

sample('disposal', 'Dispose Document')
show('disposal', 'Request disposal',
     ('action', 'Dispose Document', 'Choose Dispose Document and enter the reason for retiring the record.'),
     ('disposalDocumentDomain', 'Hardcopy or External', 'This request supports hardcopy and external documents. Choose Hardcopy.'),
     ('disposalRequestHardcopy', 'Expired Stock Card', 'Select the expired stock card. Verify its identity and retention requirements before proceeding.'))
show('disposal', 'Record the reason',
     ('requestDisposalReason', 'Disposal Reason  /  Other', 'Choose the applicable disposal reason. We select Other.'),
     ('requestDisposalOther', 'Retention period ended', 'Explain that the retention period has ended.'),
     ('submit', 'Submit Request', 'Submit and confirm. The status changes only after the route finishes.'))
review('Review the reason', 'Dennis and Nova verify the request. Josephine checks the record once more and confirms in My Tasks.')
result('Record marked disposed', 'The stock card is now Disposed. Its history remains available for review.')

chapter('How to verify your work', 'Recap')
scene('end', 'Check the outcome',
      ('forms', 'My Requests', 'To check your work, start with the reference in My Requests.'),
      ('tasks', 'My Tasks', 'If a decision or handoff is waiting for you, finish it in My Tasks.'),
      ('done', 'Document register', 'Finally, open the register and verify the file, holder or status. That completes the walkthrough.'))
