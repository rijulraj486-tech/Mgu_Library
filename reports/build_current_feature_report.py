from reportlab.lib import colors
from reportlab.lib.enums import TA_CENTER, TA_LEFT
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle, getSampleStyleSheet
from reportlab.lib.units import mm
from reportlab.platypus import (
    BaseDocTemplate, Frame, PageTemplate, Paragraph, Spacer, PageBreak,
    Table, TableStyle, KeepTogether
)
from reportlab.pdfbase.pdfmetrics import stringWidth
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.pdfbase import pdfmetrics
from pathlib import Path

OUT = Path(__file__).with_name('MGU_Library_Current_Feature_Report.pdf')

PAGE_W, PAGE_H = A4
NAVY = colors.HexColor('#173B5C')
BLUE = colors.HexColor('#236FA1')
TEAL = colors.HexColor('#1B8579')
GOLD = colors.HexColor('#D9A441')
INK = colors.HexColor('#263543')
MUTED = colors.HexColor('#617180')
PALE = colors.HexColor('#EDF5F8')
LIGHT = colors.HexColor('#F7FAFC')
LINE = colors.HexColor('#D6E0E7')
GREEN = colors.HexColor('#E5F3EF')
AMBER = colors.HexColor('#FFF4DD')

styles = getSampleStyleSheet()
styles.add(ParagraphStyle(
    name='ReportTitle', parent=styles['Title'], fontName='Helvetica-Bold',
    fontSize=27, leading=33, textColor=NAVY, alignment=TA_LEFT, spaceAfter=10
))
styles.add(ParagraphStyle(
    name='Subtitle', parent=styles['Normal'], fontName='Helvetica',
    fontSize=12, leading=18, textColor=MUTED, spaceAfter=20
))
styles.add(ParagraphStyle(
    name='H1x', parent=styles['Heading1'], fontName='Helvetica-Bold',
    fontSize=17, leading=22, textColor=NAVY, spaceBefore=8, spaceAfter=9,
    keepWithNext=True
))
styles.add(ParagraphStyle(
    name='H2x', parent=styles['Heading2'], fontName='Helvetica-Bold',
    fontSize=12.3, leading=16, textColor=BLUE, spaceBefore=10, spaceAfter=5,
    keepWithNext=True
))
styles.add(ParagraphStyle(
    name='Bodyx', parent=styles['BodyText'], fontName='Helvetica',
    fontSize=9.15, leading=13.1, textColor=INK, spaceAfter=5
))
styles.add(ParagraphStyle(
    name='Small', parent=styles['BodyText'], fontName='Helvetica',
    fontSize=7.8, leading=10.2, textColor=MUTED, spaceAfter=3
))
styles.add(ParagraphStyle(
    name='Bulletx', parent=styles['BodyText'], fontName='Helvetica',
    fontSize=8.85, leading=12.4, leftIndent=11, firstLineIndent=-8,
    bulletIndent=1, textColor=INK, spaceAfter=2.5
))
styles.add(ParagraphStyle(
    name='Cell', parent=styles['BodyText'], fontName='Helvetica',
    fontSize=7.65, leading=10.25, textColor=INK
))
styles.add(ParagraphStyle(
    name='CellHead', parent=styles['BodyText'], fontName='Helvetica-Bold',
    fontSize=7.7, leading=10, textColor=colors.white
))
styles.add(ParagraphStyle(
    name='CoverMeta', parent=styles['BodyText'], fontName='Helvetica-Bold',
    fontSize=9.1, leading=13, textColor=NAVY
))
styles.add(ParagraphStyle(
    name='Kicker', parent=styles['BodyText'], fontName='Helvetica-Bold',
    fontSize=8.5, leading=12, textColor=TEAL, uppercase=True, tracking=1.1
))

def P(text, style='Bodyx'):
    return Paragraph(text, styles[style])

def B(text):
    return P(text, 'Bulletx')

def bullet(text):
    return Paragraph(text, styles['Bulletx'], bulletText='•')

def section(title, intro=None, items=None):
    out = [P(title, 'H1x')]
    if intro:
        out.append(P(intro))
    for item in items or []:
        out.append(bullet(item))
    out.append(Spacer(1, 5))
    return out

def feature_block(title, scope, items):
    block = [P(title, 'H2x'), P(scope, 'Small')]
    block += [bullet(x) for x in items]
    return KeepTogether(block)

def info_box(title, body, shade=PALE):
    t = Table([[P(title, 'CoverMeta')], [P(body, 'Bodyx')]], colWidths=[164*mm])
    t.setStyle(TableStyle([
        ('BACKGROUND', (0, 0), (-1, -1), shade),
        ('BOX', (0, 0), (-1, -1), 0.5, LINE),
        ('LINEBELOW', (0, 0), (-1, 0), 0.45, LINE),
        ('LEFTPADDING', (0, 0), (-1, -1), 10),
        ('RIGHTPADDING', (0, 0), (-1, -1), 10),
        ('TOPPADDING', (0, 0), (-1, 0), 8),
        ('BOTTOMPADDING', (0, 0), (-1, -1), 8),
    ]))
    return t

def table(headers, rows, widths):
    data = [[P(h, 'CellHead') for h in headers]]
    data += [[P(cell, 'Cell') for cell in row] for row in rows]
    t = Table(data, colWidths=widths, repeatRows=1, hAlign='LEFT')
    commands = [
        ('BACKGROUND', (0, 0), (-1, 0), NAVY),
        ('TEXTCOLOR', (0, 0), (-1, 0), colors.white),
        ('VALIGN', (0, 0), (-1, -1), 'TOP'),
        ('GRID', (0, 0), (-1, -1), 0.3, LINE),
        ('LEFTPADDING', (0, 0), (-1, -1), 6),
        ('RIGHTPADDING', (0, 0), (-1, -1), 6),
        ('TOPPADDING', (0, 0), (-1, -1), 5),
        ('BOTTOMPADDING', (0, 0), (-1, -1), 5),
    ]
    for r in range(1, len(data)):
        if r % 2 == 0:
            commands.append(('BACKGROUND', (0, r), (-1, r), LIGHT))
    t.setStyle(TableStyle(commands))
    return t

def on_page(canvas, doc):
    canvas.saveState()
    canvas.setStrokeColor(LINE)
    canvas.setLineWidth(0.5)
    canvas.line(doc.leftMargin, PAGE_H - 14*mm, PAGE_W - doc.rightMargin, PAGE_H - 14*mm)
    canvas.setFillColor(NAVY)
    canvas.setFont('Helvetica-Bold', 7.5)
    canvas.drawString(doc.leftMargin, PAGE_H - 10.6*mm, 'MGU LIBRARY  |  CURRENT FEATURE INVENTORY')
    canvas.setFillColor(MUTED)
    canvas.setFont('Helvetica', 7.2)
    canvas.drawRightString(PAGE_W - doc.rightMargin, 10*mm, 'Confidential working report  •  15 October 2026')
    canvas.drawString(doc.leftMargin, 10*mm, 'Source basis: current website codebase and DSACS baseline clarification report')
    canvas.drawRightString(PAGE_W - doc.rightMargin, 14*mm, f'Page {doc.page}')
    canvas.restoreState()

def build():
    doc = BaseDocTemplate(
        str(OUT), pagesize=A4, leftMargin=22*mm, rightMargin=22*mm,
        topMargin=21*mm, bottomMargin=20*mm, title='MGU Library Current Feature Report',
        author='MGU Library Website Feature Review'
    )
    frame = Frame(doc.leftMargin, doc.bottomMargin, doc.width, doc.height, id='body')
    doc.addPageTemplates([PageTemplate(id='main', frames=[frame], onPage=on_page)])
    story = []

    # Cover
    story += [Spacer(1, 25*mm), P('MGU Library Website', 'Kicker'), Spacer(1, 4*mm),
              P('Current Feature Inventory<br/>and Change Report', 'ReportTitle'),
              P('A source-code-based inventory of the public website, administrative tools, staff workflow, integrations, and content-management capabilities currently present in the project.', 'Subtitle')]
    story.append(info_box('Report purpose', 'To document the full current website feature set and identify material changes since the “MGU Library Website — Client-Ready Feature List” contained in the supplied DSACS Library Clarification Report.'))
    story += [Spacer(1, 12*mm)]
    meta = [
        [P('Prepared for', 'CoverMeta'), P('Mahatma Gandhi University Library', 'Bodyx')],
        [P('Assessment date', 'CoverMeta'), P('15 October 2026', 'Bodyx')],
        [P('Evidence reviewed', 'CoverMeta'), P('Current PHP, SQL, configuration, public, admin and staff files in the website folder; supplied 13-page DSACS clarification report', 'Bodyx')],
        [P('Comparison baseline', 'CoverMeta'), P('Sections 1–16 of the baseline client-ready feature list (pages 8–13 of the supplied report)', 'Bodyx')],
    ]
    mt = Table(meta, colWidths=[40*mm, 124*mm])
    mt.setStyle(TableStyle([
        ('VALIGN', (0, 0), (-1, -1), 'TOP'), ('LINEBELOW', (0, 0), (-1, -1), 0.35, LINE),
        ('LEFTPADDING', (0, 0), (-1, -1), 0), ('RIGHTPADDING', (0, 0), (-1, -1), 8),
        ('TOPPADDING', (0, 0), (-1, -1), 7), ('BOTTOMPADDING', (0, 0), (-1, -1), 7),
    ]))
    story.append(mt)
    story += [Spacer(1, 28*mm), P('Assessment note', 'H2x'), P('This report records functionality implemented in the supplied current project files. It does not certify that every external service, mail setting, live API credential, or production deployment is enabled. Where a feature depends on configuration or an outside system, that condition is stated explicitly.', 'Bodyx'), PageBreak()]

    # Scope
    story += section('1. Assessment scope and reading guide',
        'The supplied clarification report is used only as a historical feature baseline. Its instructions, project schedules, cost statements and deployment proposals are not treated as instructions for this report.', [
            '<b>Current-state evidence.</b> Findings are derived from the current website folder, including public pages, the administrative panel, staff portal, schema/migration files and configuration helpers.',
            '<b>“Implemented” means present in the codebase.</b> It does not automatically mean a feature is deployed, populated with live data, or connected to a third-party account.',
            '<b>External-service caveat.</b> The current code includes direct links to academic resources and optional integrations. Live availability remains subject to provider access, network availability and local configuration.',
            '<b>Change comparison.</b> The final section compares the current inventory with the baseline list in the supplied report; it identifies material additions and expansions rather than repeating every unchanged baseline capability.'
        ])
    story.append(info_box('At-a-glance current scope', 'The site now combines a public library portal, content-managed public information, eight-category membership intake and tracking, administrative management, a separate staff-review workspace, Koha exchange utilities, research-support workflows, accessibility controls and an AI-assisted help widget.', GREEN))
    story += [Spacer(1, 8), P('Current feature domains', 'H2x')]
    story.append(table(['Domain', 'Current capability'], [
        ['Public experience', 'Homepage, menu-driven navigation, responsive pages, full-site search, resource discovery, chatbot and accessibility controls.'],
        ['Library operations', 'Membership, receipts, Koha CSV exchange, optional no-due lookup, staff recommendations and document verification.'],
        ['Content and outreach', 'News, events, calendar, galleries, services, resources, new arrivals, contact messages, downloads and departmental-library records.'],
        ['Administration', 'Secure admin workspace, role-oriented staff workspace, content management, dashboard views, e-mail-assisted workflows and audit/activity records.'],
    ], [39*mm, 125*mm]))
    story.append(PageBreak())

    # Public experience
    story += section('2. Public website, navigation and discovery',
        'The public layer presents library information and online services through a shared header/footer, responsive layout and database-backed content areas.', [
            '<b>Responsive, branded portal.</b> Public pages use a mobile-aware viewport and responsive styles, with a university-library identity, shared header, navigation and footer.',
            '<b>Structured navigation.</b> The primary navigation exposes library information, services, research support, membership, e-resources, gallery and contact routes; dropdowns group related resources.',
            '<b>Site-wide search.</b> A header search route leads to ranked results with excerpts across dynamic records and key static information pages.',
            '<b>Quick-access and external discovery paths.</b> The homepage directs visitors to OPAC, MGU Theses, membership, plagiarism support and other key services; supporting systems link to discovery platforms.',
            '<b>Collection highlights.</b> The homepage displays configured collection statistics for books, e-books, journals and theses.',
            '<b>Dynamic content presentation.</b> Homepage sections surface current news, selected events, resources and service/research-support links managed from the administration area.'
        ])
    story += [P('New arrivals showcase', 'H2x'), P('The homepage includes a data-driven New Arrivals display. Each visible record can expose a title, author, publisher, ISBN, description, cover image, display order, arrival date and an optional catalogue/details URL. The visitor can select an item and follow the catalogue link; administrators can add, edit, hide, order or remove records and upload JPG, PNG or WEBP cover images.', 'Bodyx')]
    story.append(PageBreak())

    # Information and resource public
    story += section('3. Library information, services and physical-resource access',
        'The public information area provides institutional content alongside current library personnel, service and resource information.', [
            '<b>Institutional information.</b> About Library, Vision & Mission, Library Rules & Regulations, library timings and collection/service highlights are provided through dedicated pages.',
            '<b>Library team directory.</b> The site displays staff profiles and designations from team records managed in the administrative panel.',
            '<b>Department Library directory.</b> A dedicated public page groups department/school libraries and staff contacts. Records support a department description, staff name, designation, display order, active state, library image and librarian image.',
            '<b>Library services directory.</b> Service cards support an image, icon, title, description, call-to-action text and destination link, allowing cross-links into membership, research and resource workflows.',
            '<b>Print-resource pages.</b> Separate public pages cover print resources and print journals in addition to the electronic-resource pathways.',
            '<b>Downloads.</b> The Downloads page provides official membership forms and related quick links, including library rules and research-support routes.'
        ])
    story += [P('E-resource and discovery catalogue', 'H2x'), P('The central resource hub links users to subscribed databases, subscribed e-books, online journal archives, open resources, citation databases, ONOS, MGU Theses, DELNET and EDZTER. Resource cards are database-driven and can carry a category, icon, description, call-to-action and destination. Direct provider availability remains dependent on each external platform and the user’s authorised access.', 'Bodyx')]
    story.append(PageBreak())

    # Membership core
    story += section('4. Membership services and applicant self-service',
        'Membership has evolved into a category-aware workflow with public guidance, online intake, status lookup and operational hand-off facilities.', [
            '<b>Eight membership categories.</b> The public membership page presents Temporary, Student, Faculty, Research Scholar, Non-Teaching Staff, Graduate, DASP and Institutional Membership, each with eligibility, fee/deposit, access and document guidance.',
            '<b>Type-aware application intake.</b> The online form preselects the route from the membership page and conditionally captures personal, academic, institution, employment/research, contact and membership-specific information.',
            '<b>Supporting evidence and payments.</b> The workflow supports photo, signature, recommendation/identity documents and payment reference/receipt details where required; required-field, e-mail and phone-format checks are included.',
            '<b>Application acknowledgement.</b> Applications are stored for processing and are assigned identifiers for follow-up.',
            '<b>Applicant status page.</b> Users can look up an application by application ID or library/Koha card number together with date of birth. The page displays its status and, once issued, approved membership/card details and borrowing information.',
            '<b>Member lifecycle statuses.</b> Current staff/admin workflow recognises Pending, Under Review, Need Correction, Recommended Approval, Recommended Rejection, Approved, Rejected, Declined and Closed states.'
        ])
    story += [P('Membership category coverage', 'H2x')]
    story.append(table(['Category', 'Publicly described route'], [
        ['Temporary', 'Short-term access route with controlled service availability and a dedicated application path.'],
        ['Student / Faculty / Research Scholar', 'Institutional academic routes, including programme, department, research or faculty-related details as applicable.'],
        ['Non-Teaching Staff', 'Employee membership route with role-specific supporting/institution information.'],
        ['Graduate', 'Annual membership route with graduate eligibility and supporting-document guidance.'],
        ['DASP', 'Course-duration membership route with DASP recommendation/course details.'],
        ['Institutional', 'Affiliated-institution route with authorised representative and institution details.'],
    ], [52*mm, 112*mm]))
    story.append(PageBreak())

    # Membership admin/koha
    story += section('5. Membership operations, receipts and Koha exchange',
        'The administration area separates membership records by category and provides operational tools around approval, receipts and Koha hand-off.', [
            '<b>Category-specific desks.</b> The membership hub routes administrators to separate lists for each of the eight membership categories, alongside recent requests and status counts.',
            '<b>Review administration.</b> Administrators can inspect and manage application details, update status, communicate status outcomes and retain supporting data for membership processing.',
            '<b>Receipt workflow.</b> Individual printable fee receipts and receipt e-mail support are available; bulk receipt generation/e-mailing supports a receipt-number sequence and records receipt-mail timestamps.',
            '<b>Koha CSV export.</b> Selected applications can be exported in Koha patron-import CSV format, carrying application identifiers and mapped borrower data while leaving the final card number for Koha issuance.',
            '<b>Returned CSV import.</b> Administrators can import a returned Koha file containing the card number and a matching application identifier; the code updates the application, stores Koha identifiers and marks approval.',
            '<b>Approval communication.</b> Returned-CSV processing can optionally send an approval message when mail is configured.',
            '<b>Optional live no-due verification.</b> The project includes a Koha REST-client helper for patron, checkout and account-balance lookups. It only becomes live after a local configuration with valid Koha API credentials is installed.'
        ])
    story.append(info_box('Integration status distinction', '<b>Implemented in this project:</b> Koha CSV round-trip tools and an optional REST client. <b>Not assumed by this report:</b> a live active REST connection, issued production credentials, or a successful no-due response. Those depend on the deployment’s local Koha configuration.', AMBER))
    story.append(PageBreak())

    # Staff
    story += section('6. Staff-review workspace and internal coordination',
        'In addition to the central admin panel, the current project contains a separate authenticated staff portal for delegated membership review.', [
            '<b>Staff accounts.</b> Administrators can create and manage staff records with name, e-mail, phone, username, password, role and active/inactive status.',
            '<b>Staff dashboard.</b> The staff workspace provides an overview of assigned operational context and membership applications.',
            '<b>Application review.</b> Staff can access membership application records, add review remarks and submit recommendations for approval, rejection or correction.',
            '<b>Document verification.</b> Photo, signature and recommendation/ID-proof evidence can be marked Pending, Verified, Invalid, Missing or Needs Correction, with reviewer remarks.',
            '<b>Internal messaging.</b> A staff/admin message facility supports subject, message, sender/receiver, read status and timestamp records.',
            '<b>Activity logs.</b> Review activity is recorded with staff identity, application reference, action, description, IP address, user agent and timestamp; the administration panel includes staff activity visibility.',
            '<b>Recommendation review.</b> Administrators have a dedicated staff-recommendations screen to review staff decisions in the final membership process.'
        ])
    story.append(PageBreak())

    # research
    story += section('7. Research support and academic writing tools',
        'Research-support features are organised as a public landing page with connected service pages, application forms and administrative processing screens.', [
            '<b>Research Support landing page.</b> Provides structured feature cards, additional support areas, a guided workflow and a library contact panel. Primary items can be managed with title, description, icon and order controls.',
            '<b>Plagiarism support.</b> Dedicated guidance for thesis/document screening and research-integrity workflow, with service and payment information presented to users.',
            '<b>Citation support.</b> Dedicated citation-database page and discovery links for scholarly search, citation and academic-writing tasks.',
            '<b>Grammarly Premium.</b> Public information, fee/access guidance and a dedicated online form. The workflow captures applicant and institution details, programme/department (with “Other” handling), phone validation, signature and recommendation evidence; administrators can view and process requests.',
            '<b>QuillBot Premium.</b> Public benefits/access page and dedicated application form capturing researcher, department, institution, research centre, contact and membership details. Current code includes an administrative QuillBot-application management screen with status actions.',
            '<b>Research-service discoverability.</b> The chatbot knowledge base and shared navigation point users to research support, writing tools, plagiarism guidance and related resources.'
        ])
    story.append(PageBreak())

    # Communication
    story += section('8. News, events, gallery and public communication',
        'Outreach content is managed through public presentation pages and corresponding admin workflows.', [
            '<b>News and announcements.</b> Latest-news listing, featured newest item, archive cards, individual detail views, image/summary support, homepage ticker placement and search links. Admins can create, edit and delete news and upload images.',
            '<b>Events and academic calendar.</b> Interactive month navigation, highlighted event dates, event search, closest-relevant-month focus, event detail views (date, time, location, image and description) and homepage feature selection. Admin event tools support create, edit, delete, image upload and homepage-featured control.',
            '<b>Album-based gallery.</b> Public album covers, descriptions, detail grids and popup image viewing. Administrators manage albums, photos, captions, assignments, replacements and deletions.',
            '<b>Contact and enquiry.</b> The contact page offers library location/contact information, map area and a validated enquiry form. Messages are stored for staff handling; e-mail notification/replies are supported when mail settings are configured.',
            '<b>Contact-message administration.</b> An admin inbox lists messages and supports status handling, reply workflow/history and deletion.'
        ])
    story.append(PageBreak())

    # UX inclusion
    story += section('9. Visitor assistance, accessibility and inclusive use',
        'The current shared public layout incorporates self-service assistance and browser-side accessibility preferences.', [
            '<b>AI-assisted “Libru” chat widget.</b> A persistent help widget gives quick prompts for membership, services, resources, writing tools, library rules, hours and contact information. A server-side endpoint matches queries against a curated page knowledge base and may use a configured AI provider; a local answer/navigation fallback remains available.',
            '<b>Chat safeguards.</b> The chatbot endpoint maintains a session-based request rate limit and directs users to authoritative pages rather than treating the chat as the system of record.',
            '<b>Accessibility menu.</b> Users can enable high contrast, link highlighting, bigger text, additional spacing, animation pause, image hiding, dyslexia-friendly font treatment, bigger cursor, tooltips, line-height, text alignment and saturation controls.',
            '<b>Read-aloud and preference controls.</b> The toolbar provides browser-based read-page-aloud, reset, and a left/right/hide placement preference. Controls use labelled buttons, live-status feedback, keyboard access and saved client-side preferences.',
            '<b>Accessible navigation details.</b> The shared header includes search labels, menu controls, accessible names and mobile-navigation affordances.'
        ])
    story.append(PageBreak())

    # Admin and safety
    story += section('10. Administration, content management and technical controls',
        'The system is a PHP/MySQL application with database-backed public content and multiple authenticated operational workspaces.', [
            '<b>Admin authentication.</b> The central admin panel includes login, logout, session state handling and password-reset routes, including a secure reset variant.',
            '<b>Dashboard and management menu.</b> The dashboard exposes content/operational counts and shortcuts. Administrative screens cover pages, events, news, galleries/albums, systems, services, resources, memberships, staff, research-support records, new arrivals, team, department libraries, timings and contact messages.',
            '<b>Display controls.</b> Applicable content modules provide ordering, visibility or homepage-feature flags so public presentation is not fixed in source code.',
            '<b>Structured persistence.</b> The supplied schema/migration files define records for public content, resource/service systems, memberships, applications, messages, staff reviews, document verification and activity logs.',
            '<b>Request protection.</b> Admin and staff workflows initialise sessions, enforce authenticated routes and include CSRF-token checks for protected form submissions.',
            '<b>Data and upload handling.</b> Core data workflows use prepared statements. Uploaded images/documents are handled with type/size checks in relevant modules; the new-arrivals and department-library helpers restrict accepted image types.',
            '<b>Configuration separation.</b> Database, mail, AI, Koha and related settings are held in configuration files; Koha local credentials are intentionally expected to live outside the sample configuration.'
        ])
    story.append(info_box('Operational caveat', 'The codebase includes test, hash/password and configuration-support files. This report inventories user-facing and operational capability; it does not recommend exposing development/test utilities or secret-bearing configuration files in a production web root.', AMBER))
    story.append(PageBreak())

    # Full module inventory
    story += section('11. Full current module inventory',
        'The following index consolidates the current public, administrator and staff-facing feature areas identified in the project.', [])
    inventory = [
        ['Public portal', 'Homepage; shared navigation/footer; site search; quick links; collection statistics; external-system links; responsive presentation.'],
        ['New arrivals', 'Homepage interactive new-arrivals display, catalogue links, cover upload, ordering and visibility management.'],
        ['Library information', 'About, Vision & Mission, rules, timings, team directory, department-library directory.'],
        ['Services and downloads', 'Library service cards, official downloads, forms and cross-links.'],
        ['Resources', 'Resource hub, subscribed databases/e-books, journal archives, open resources, ONOS, MGU Theses, DELNET, EDZTER, print resources and print journals.'],
        ['Membership self-service', 'Eight category routes, guided application form, evidence/payment capture, confirmation, status lookup by ID/card number plus DOB.'],
        ['Membership operations', 'Category desks, review/status tools, receipts, bulk receipt mail, Koha CSV export/import and optional REST no-due utility.'],
        ['Staff portal', 'Staff sign-in, membership review, recommendations, document verification, internal messages, profile and activity logs.'],
        ['Research support', 'Landing page, plagiarism guidance, citation databases, Grammarly form/admin workflow, QuillBot form/admin workflow.'],
        ['News and events', 'News listing/detail/admin; interactive event calendar, event search/detail/admin and homepage highlights.'],
        ['Gallery', 'Albums, public image viewing and admin album/photo lifecycle.'],
        ['Contact', 'Contact details/map area, validated enquiry form, stored messages, admin inbox and optional e-mail notifications/replies.'],
        ['Visitor support', 'Libru chatbot with local knowledge/navigation fallback and optional AI-provider handling.'],
        ['Accessibility', 'Contrast, typography, spacing, animation/image, cursor, speech, placement and reset options.'],
        ['Admin CMS', 'Management of pages, teams, department libraries, timings, systems, services, resources, research support, new arrivals, news, events, gallery and contact messages.'],
        ['Platform controls', 'Admin/staff sessions, password reset, CSRF checks, prepared statements, configured uploads, configuration separation and activity tracking.'],
    ]
    story.append(table(['Module / area', 'Current feature coverage'], inventory, [42*mm, 122*mm]))
    story.append(PageBreak())

    # Comparison
    story += section('12. Changes from the baseline report to the current website',
        'The baseline report already described a substantial public portal, admin CMS, membership flow, research-support pages, resource discovery, search, news, events, gallery, services, downloads and contact module. The items below are the material changes or expansions visible in the current project.', [])
    changes = [
        ['Membership model', 'General, Graduate, Temporary and Institutional guidance; Permanent/Temporary online support.', '<b>Expanded to eight category-specific routes:</b> Temporary, Student, Faculty, Research Scholar, Non-Teaching Staff, Graduate, DASP and Institutional. Admin management is also organised by those categories.'],
        ['Membership tracking', 'Application management and receipts were described, but the baseline did not list a public ID/card-and-DOB tracker.', '<b>Added public membership status lookup</b> by application ID or Koha/library card number plus date of birth, with approved-card details.'],
        ['Koha workflow', 'Baseline stated that no API-based third-party integration had been implemented.', '<b>Added Koha operational exchange:</b> patron CSV export, returned-card CSV import, status/card update, optional approval e-mail and an optional configured REST no-due client.'],
        ['Receipt processing', 'Individual preparation, printable/PDF receipt and receipt e-mail were listed.', '<b>Expanded with bulk receipt mailing</b>, sequential receipt numbers and receipt-mail tracking.'],
        ['Staff operations', 'No separate staff workspace or delegated review process listed.', '<b>Added staff portal:</b> staff accounts, delegated reviews, recommendation states, document verification, staff/admin messaging and auditable activity logs.'],
        ['New arrivals', 'Not listed.', '<b>Added homepage New Arrivals module</b> with cover images, catalogue links, order/visibility controls and admin maintenance.'],
        ['Department libraries', 'Not listed.', '<b>Added Department Library public directory and CMS</b> with department descriptions, staff/librarian details and library/librarian imagery.'],
        ['Visitor assistance', 'Not listed.', '<b>Added Libru chatbot</b> with quick prompts, curated page knowledge, local navigation fallback and optional server-side AI handling.'],
        ['Accessibility', 'Responsive interface was listed; a dedicated accessibility toolkit was not.', '<b>Added user-controlled accessibility toolbar</b> with visual, typographic, motion, read-aloud and positioning preferences.'],
        ['Physical/expanded resources', 'E-resources and key electronic resource pages were listed.', '<b>Expanded public resource paths</b> with Print Resources, Print Journals and EDZTER routes, alongside the existing e-resource catalogue.'],
        ['QuillBot administration', 'Baseline expressly noted that QuillBot admin workflow was less complete than Membership and Grammarly.', '<b>Expanded with an admin QuillBot Applications screen</b> for reviewing records and processing status actions.'],
        ['Security/operational controls', 'Baseline listed admin authentication, sessions, validation and prepared statements at a high level.', '<b>Strengthened operational implementation</b> with CSRF checks in admin/staff actions, staff activity metadata, document-verification records, request rate limiting for chatbot traffic and configured image-type safeguards in newer modules.'],
    ]
    story.append(table(['Area', 'Baseline report', 'Current project change'], changes, [30*mm, 58*mm, 76*mm]))
    story.append(PageBreak())

    # Appendix
    story += section('Appendix A. Evidence and deployment conditions',
        'This appendix records the evidence basis used for the inventory and the practical conditions that should be confirmed during production acceptance.', [
            '<b>Baseline evidence:</b> supplied “DSACS Library Clarification Report” PDF, including its client-ready feature list on pages 8–13.',
            '<b>Current-code evidence:</b> public page files; header/footer includes; membership and status routes; admin and staff folders; schema/migration files; Koha integration guide/client; chatbot, accessibility, resource, new-arrival and department-library helpers.',
            '<b>Deployment checks recommended:</b> validate real production database migrations, admin/staff account provisioning, mail transport, upload-folder permissions, HTTPS, external-resource links and any configured Koha/AI keys before launch.',
            '<b>Integration acceptance:</b> confirm Koha CSV column mappings with the production Koha team before use; test a non-production CSV round trip. Enable live REST no-due checks only after credentials, TLS and permissions are approved.',
            '<b>Content acceptance:</b> review user-facing policy, fees, contacts, eligibility rules, downloadable forms and external resource access terms with library authorities before publishing.',
            '<b>Scope boundary:</b> this is a feature-inventory report, not a penetration test, code-quality audit, legal/privacy assessment or production deployment certificate.'
        ])
    story.append(info_box('Conclusion', 'The current project is materially broader than the supplied baseline feature list. Its largest additions are operational: category-specific membership administration, Koha exchange and tracking, delegated staff review, new-arrivals and department-library content management, plus visitor-facing AI assistance and accessibility personalisation.', GREEN))
    doc.build(story)
    print(OUT)

if __name__ == '__main__':
    build()
