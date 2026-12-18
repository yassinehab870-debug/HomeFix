"""Draws the HomeFix UML diagrams in the notation of the system-modeling lecture (chapter 5).

    python tools/draw-uml-diagrams.py

Writes docs/diagrams/<name>.svg, then renders each one to <name>.png with headless Chrome.

Why not Mermaid for these diagrams: Mermaid has no use-case diagram, so it cannot draw a
stick-figure actor or a generalization arrow with a hollow triangle, and its flowchart shapes
do not match the lecture's activity and state symbols. The other diagrams (sequence, class,
ERD, Gantt, navigation, architecture) stay in Mermaid.

Lecture symbols used here:
  use case  - stick-figure actor, oval use case, system boundary, plain association line,
              dashed open arrow for <<include>> (base -> included) and <<extend>>
              (extending -> base), solid line with hollow triangle for generalization.
  context   - level 0 data flow diagram: the system as one circle in the middle, external
              entities as boxes around it, labelled data flows (as the ATM example).
  activity  - filled start circle, ringed end circle, rounded activities, empty decision
              diamond with [guards] on the arrows, black fork and join bars.
  state     - rounded states with a "do:" action, events on the arrows, start and end circles.
"""

import math
import os
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, '..', 'documentation', 'diagrams')
CHROME = r'C:\Program Files\Google\Chrome\Application\chrome.exe'

BLUE = '#1A9FDB'   # outline colour of the lecture figures
FONT = 'Arial, Helvetica, sans-serif'


def esc(s):
    return s.replace('&', '&amp;').replace('<', '&lt;').replace('>', '&gt;')


class Svg:
    def __init__(self, w, h):
        self.w, self.h, self.parts = w, h, []

    def add(self, s):
        self.parts.append(s)

    def text(self, x, y, lines, size=14, weight='normal', anchor='middle', italic=False, bg=False):
        if isinstance(lines, str):
            lines = lines.split('\n')
        lh = size * 1.22
        y0 = y - (len(lines) - 1) * lh / 2
        if bg:
            wmax = max(len(l) for l in lines) * size * 0.53
            x0 = x - wmax / 2 if anchor == 'middle' else (x if anchor == 'start' else x - wmax)
            self.add(f'<rect x="{x0 - 3:.1f}" y="{y0 - size * 0.9:.1f}" width="{wmax + 6:.1f}" '
                     f'height="{lh * len(lines) + 2:.1f}" fill="white"/>')
        style = ' font-style="italic"' if italic else ''
        for i, line in enumerate(lines):
            self.add(f'<text x="{x:.1f}" y="{y0 + i * lh + size * 0.35:.1f}" font-size="{size}" '
                     f'font-weight="{weight}" text-anchor="{anchor}"{style}>{esc(line)}</text>')

    def line(self, pts, dashed=False, head=None, width=1.4, color='#000'):
        d = 'M' + ' L'.join(f'{x:.1f},{y:.1f}' for x, y in pts)
        dash = ' stroke-dasharray="7,5"' if dashed else ''
        mk = f' marker-end="url(#{head})"' if head else ''
        self.add(f'<path d="{d}" fill="none" stroke="{color}" stroke-width="{width}"{dash}{mk}/>')

    def save(self, name):
        defs = f'''<defs>
  <marker id="open" viewBox="0 0 12 12" refX="11" refY="6" markerWidth="12" markerHeight="12" orient="auto-start-reverse" markerUnits="userSpaceOnUse">
    <path d="M1,1 L11,6 L1,11" fill="none" stroke="#000" stroke-width="1.4"/></marker>
  <marker id="filled" viewBox="0 0 12 12" refX="11" refY="6" markerWidth="11" markerHeight="11" orient="auto-start-reverse" markerUnits="userSpaceOnUse">
    <path d="M1,1 L11,6 L1,11 z" fill="#000"/></marker>
  <marker id="triangle" viewBox="0 0 20 20" refX="19" refY="10" markerWidth="20" markerHeight="20" orient="auto" markerUnits="userSpaceOnUse">
    <path d="M1,1 L19,10 L1,19 z" fill="white" stroke="#000" stroke-width="1.4"/></marker>
</defs>'''
        body = '\n'.join(self.parts)
        svg = (f'<svg xmlns="http://www.w3.org/2000/svg" width="{self.w}" height="{self.h}" '
               f'viewBox="0 0 {self.w} {self.h}" font-family="{FONT}">\n{defs}\n'
               f'<rect width="100%" height="100%" fill="white"/>\n{body}\n</svg>\n')
        path = os.path.join(OUT, name + '.svg')
        with open(path, 'w', encoding='utf-8') as f:
            f.write(svg)
        return path


# ---------------------------------------------------------------- shapes and clipping

def clip_ellipse(cx, cy, rx, ry, tx, ty):
    dx, dy = tx - cx, ty - cy
    t = 1 / math.sqrt((dx / rx) ** 2 + (dy / ry) ** 2)
    return cx + dx * t, cy + dy * t


def clip_rect(cx, cy, hw, hh, tx, ty):
    dx, dy = tx - cx, ty - cy
    t = min(hw / abs(dx) if dx else 1e9, hh / abs(dy) if dy else 1e9)
    return cx + dx * t, cy + dy * t


class Node:
    """A shape with a centre and a way to find the point on its edge towards (tx, ty)."""

    def __init__(self, kind, x, y, w, h):
        self.kind, self.x, self.y, self.w, self.h = kind, x, y, w, h

    def edge(self, tx, ty):
        if self.kind == 'ellipse':
            return clip_ellipse(self.x, self.y, self.w / 2, self.h / 2, tx, ty)
        if self.kind == 'diamond':
            dx, dy = tx - self.x, ty - self.y
            t = 1 / (abs(dx) / (self.w / 2) + abs(dy) / (self.h / 2))
            return self.x + dx * t, self.y + dy * t
        return clip_rect(self.x, self.y, self.w / 2, self.h / 2, tx, ty)

    def top(self):
        return self.x, self.y - self.h / 2

    def bottom(self):
        return self.x, self.y + self.h / 2

    def left(self):
        return self.x - self.w / 2, self.y

    def right(self):
        return self.x + self.w / 2, self.y


def connect(svg, a, b, **kw):
    p1 = a.edge(b.x, b.y)
    p2 = b.edge(a.x, a.y)
    svg.line([p1, p2], **kw)
    return p1, p2


def actor(svg, x, y, label):
    """Stick figure; (x, y) is the centre of the head. Returns a node for the arms."""
    s = f'stroke="#000" stroke-width="1.6" fill="none"'
    svg.add(f'<circle cx="{x}" cy="{y}" r="11" {s}/>')
    svg.add(f'<path d="M{x},{y + 11} L{x},{y + 46} M{x - 20},{y + 24} L{x + 20},{y + 24} '
            f'M{x},{y + 46} L{x - 16},{y + 72} M{x},{y + 46} L{x + 16},{y + 72}" {s}/>')
    svg.text(x, y + 92, label, size=14)
    return Node('rect', x, y + 30, 44, 84)


def usecase(svg, x, y, label, w=210, h=58):
    svg.add(f'<ellipse cx="{x}" cy="{y}" rx="{w / 2}" ry="{h / 2}" fill="white" stroke="{BLUE}" stroke-width="2"/>')
    svg.text(x, y, label, size=13)
    return Node('ellipse', x, y, w, h)


def boundary(svg, x, y, w, h, name):
    svg.add(f'<rect x="{x}" y="{y}" width="{w}" height="{h}" fill="none" stroke="#000" stroke-width="1.4"/>')
    svg.text(x + w / 2, y + 22, name, size=16, weight='bold')


def assoc(svg, act, uc):
    """Actor-to-use-case association: a plain line to the left end of the oval."""
    p2 = uc.left()
    p1 = act.edge(*p2)
    svg.line([p1, p2])


def relation(svg, src, dst, label, cond=None, offset=(0, -12)):
    """<<include>> / <<extend>>: dashed line, open arrow head, stereotype at the middle."""
    p1, p2 = connect(svg, src, dst, dashed=True, head='open')
    mx, my = (p1[0] + p2[0]) / 2 + offset[0], (p1[1] + p2[1]) / 2 + offset[1]
    svg.text(mx, my, label if not cond else f'{label}\n{cond}', size=12)


def generalization(svg, child, parent, pts=None):
    if pts is None:
        p1 = child.edge(parent.x, parent.y)
        p2 = parent.edge(child.x, child.y)
        pts = [p1, p2]
    svg.line(pts, head='triangle')


# ---------------------------------------------------------------- use-case diagrams

def usecase_customer():
    svg = Svg(1040, 960)
    boundary(svg, 190, 20, 830, 920, 'HomeFix')
    a = actor(svg, 85, 450, 'Customer')
    X, R, y0, dy = 420, 800, 95, 88
    rows = [
        ('Sign up / Sign in / Sign out\nFR-1.1, 1.4–1.6', 'uc1'),
        ('Edit profile,\nchange password  FR-1.7', 'uc2'),
        ('Create service request\nFR-2.1', 'uc3'),
        ('Edit request while pending\nFR-2.1', 'uc4'),
        ('View request history\nand status  FR-2.2', 'uc5'),
        ('View and compare offers\nFR-2.3', 'uc6'),
        ('Accept one offer\nFR-2.3', 'uc7'),
        ('Cancel own request\nFR-2.5', 'uc8'),
        ('Rate and review\ncompleted job  FR-2.4', 'uc9'),
        ('Read notifications\nFR-5.1', 'uc10'),
    ]
    n = {}
    for i, (label, key) in enumerate(rows):
        n[key] = usecase(svg, X, y0 + i * dy, label)
    for key in n:
        assoc(svg, a, n[key])
    n['ucP'] = usecase(svg, R, n['uc3'].y, 'Attach photos (up to 3)\nFR-2.1')
    n['ucS'] = usecase(svg, R, n['uc6'].y, 'Sort offers by\nprice / rating / ETA  FR-2.3')
    relation(svg, n['ucP'], n['uc3'], '«extend»', '[customer adds photos]', offset=(0, -22))
    relation(svg, n['ucS'], n['uc6'], '«extend»', '[customer picks a sort order]', offset=(0, -22))
    # Accept one offer <<include>> View and compare offers (base -> included)
    p1 = (X + 70, n['uc7'].y - 26)
    p2 = (X + 70, n['uc6'].y + 26)
    svg.line([p1, p2], dashed=True, head='open')
    svg.text(X + 125, (p1[1] + p2[1]) / 2, '«include»', size=12, bg=True)
    return svg.save('02-usecase-customer')


def usecase_technician():
    svg = Svg(1040, 860)
    boundary(svg, 230, 20, 790, 820, 'HomeFix')
    X, R, y0, dy = 470, 840, 90, 86
    rows = [
        ('Sign up with specialty /\nSign in  FR-1.2, 1.4–1.6', 'uc1'),
        ('Edit profile,\nchange password  FR-1.7', 'uc2'),
        ('View other specialties\nread-only  FR-3.1', 'uc4'),
        ('Read notifications\nFR-5.1', 'uc9'),
        ('Browse open requests\nin own specialty  FR-3.1', 'uc3'),
        ('Send offer\nFR-3.2', 'uc5'),
        ('Edit / withdraw own\npending offer  FR-3.2', 'uc6'),
        ('Start job /\nMark completed  FR-3.3', 'uc7'),
        ('View rating, completed\njobs and reviews  FR-3.4', 'uc8'),
    ]
    n = {}
    for i, (label, key) in enumerate(rows):
        n[key] = usecase(svg, X, y0 + i * dy, label)
    tech = actor(svg, 90, 235, 'Technician')
    vt = actor(svg, 90, 610, 'Verified technician')
    for key in ('uc1', 'uc2', 'uc4', 'uc9', 'uc3'):
        assoc(svg, tech, n[key])
    for key in ('uc5', 'uc6', 'uc7', 'uc8'):
        assoc(svg, vt, n[key])
    # actor generalization: Verified technician --|> Technician
    generalization(svg, vt, tech, [(90, 598), (90, 365)])
    n['ucA'] = usecase(svg, R, n['uc3'].y, 'Filter requests by area\nFR-3.1')
    n['ucB'] = usecase(svg, R, n['uc5'].y + 20, "Accept the customer's\nposted budget  FR-3.2")
    relation(svg, n['ucA'], n['uc3'], '«extend»', '[an area is typed]', offset=(0, -22))
    relation(svg, n['ucB'], n['uc5'], '«extend»', '[a budget was posted]', offset=(0, 26))
    p1 = (X + 70, n['uc5'].y - 26)
    p2 = (X + 70, n['uc3'].y + 26)
    svg.line([p1, p2], dashed=True, head='open')
    svg.text(X + 125, (p1[1] + p2[1]) / 2, '«include»', size=12, bg=True)
    return svg.save('03-usecase-technician')


def usecase_admin():
    svg = Svg(1100, 980)
    boundary(svg, 200, 20, 880, 940, 'HomeFix')
    X, M, R, y0, dy = 400, 700, 950, 90, 86
    rows = [
        ('Sign in / Sign out\nFR-1.3, 1.4, 1.5', 'uc1'),
        ('View platform KPIs\nFR-4.1', 'uc2'),
        ('Read audit log\nFR-4.7', 'uc9'),
        ('Read notifications\nFR-5.1', 'uc11'),
        ('Register another\nadministrator  FR-1.3', 'uc10'),
        ('Verify / revoke\ntechnician  FR-4.2', 'uc3'),
        ('Suspend / reactivate\naccount  FR-4.3', 'uc4'),
        ('Manage service\ncategories  FR-4.4', 'uc5'),
        ('Manage navigation\nmenu tree  FR-4.6', 'uc8'),
        ('Moderate content\nFR-4.5', 'ucM'),
    ]
    n = {}
    for i, (label, key) in enumerate(rows):
        n[key] = usecase(svg, X, y0 + i * dy, label)
    a = actor(svg, 85, 470, 'Administrator')
    for key in n:
        assoc(svg, a, n[key])
    n['uc6'] = usecase(svg, M - 20, n['ucM'].y - 50, 'Cancel any request\nwith reason  FR-4.5')
    n['uc7'] = usecase(svg, R - 40, n['ucM'].y + 30, 'Hide / restore review\nFR-4.5')
    # use-case generalization: child --|> parent (Moderate content)
    generalization(svg, n['uc6'], n['ucM'])
    generalization(svg, n['uc7'], n['ucM'])
    n['ucR'] = usecase(svg, R, n['uc4'].y, 'Record audit entry\nFR-4.7', w=190)
    for key in ('uc10', 'uc3', 'uc4', 'uc5', 'uc8', 'uc6', 'uc7'):
        connect(svg, n[key], n['ucR'], dashed=True, head='open')
    svg.text(R, n['ucR'].y - 62, '«include»\n(from every admin change)', size=12, bg=True)
    return svg.save('04-usecase-admin')


# ---------------------------------------------------------------- context (level 0 DFD)

def context():
    svg = Svg(1180, 760)
    cx, cy, r = 590, 380, 115
    svg.add(f'<circle cx="{cx}" cy="{cy}" r="{r}" fill="#FBBC2E" stroke="#000" stroke-width="1.4"/>')
    svg.text(cx, cy, 'HomeFix\nSystem', size=20, weight='bold')
    sysnode = Node('ellipse', cx, cy, 2 * r, 2 * r)

    def entity(x, y, label, fill='#0B4F6C'):
        svg.add(f'<rect x="{x - 105}" y="{y - 36}" width="210" height="72" fill="{fill}" stroke="#000"/>')
        svg.add(f'<text x="{x}" y="{y + 5}" font-size="16" font-weight="bold" fill="white" '
                f'text-anchor="middle">{esc(label)}</text>')
        return Node('rect', x, y, 210, 72)

    cust = entity(140, 110, 'Customer')
    tech = entity(140, 380, 'Technician')
    admin = entity(140, 650, 'Administrator')
    db = entity(1040, 200, 'MariaDB database', fill='#8E2C55')
    files = entity(1040, 560, 'Photo storage', fill='#8E2C55')
    fonts = entity(590, 60, 'Google Fonts')

    def flow(ent, label, both=True, into_system=True):
        """One labelled data flow between an entity and the system, as in the ATM example:
        a double arrow when data goes both ways, the label sitting on the line."""
        p1 = ent.edge(cx, cy)
        p2 = clip_ellipse(cx, cy, r, r, ent.x, ent.y)
        if not into_system:
            p1, p2 = p2, p1
        start = ' marker-start="url(#filled)"' if both else ''
        svg.add(f'<path d="M{p1[0]:.1f},{p1[1]:.1f} L{p2[0]:.1f},{p2[1]:.1f}" stroke="#000" '
                f'stroke-width="1.4" marker-end="url(#filled)"{start}/>')
        svg.text((p1[0] + p2[0]) / 2, (p1[1] + p2[1]) / 2, label, size=13, bg=True)

    flow(cust, 'request details, reviews /\noffers, status, notifications')
    flow(tech, 'offers, job updates /\nmatching requests, rating')
    flow(admin, 'verifications, moderation /\nKPIs, audit log')
    flow(db, 'records')
    flow(files, 'photo files')
    flow(fonts, 'font stylesheet', both=False)
    return svg.save('01-context')


# ---------------------------------------------------------------- activity diagram

def activity():
    svg = Svg(1180, 1010)

    def act(x, y, label, w=200, h=56):
        svg.add(f'<rect x="{x - w / 2}" y="{y - h / 2}" width="{w}" height="{h}" rx="22" ry="22" '
                f'fill="white" stroke="{BLUE}" stroke-width="2"/>')
        svg.text(x, y, label, size=13)
        return Node('rect', x, y, w, h)

    def decision(x, y):
        s = 22
        svg.add(f'<path d="M{x},{y - s} L{x + s},{y} L{x},{y + s} L{x - s},{y} z" fill="white" stroke="#000" stroke-width="1.4"/>')
        return Node('diamond', x, y, 2 * s, 2 * s)

    def bar(x, y, w=300):
        svg.add(f'<rect x="{x - w / 2}" y="{y - 4}" width="{w}" height="8" fill="#000"/>')
        return Node('rect', x, y, w, 8)

    def start(x, y):
        svg.add(f'<circle cx="{x}" cy="{y}" r="13" fill="{BLUE}"/>')
        return Node('ellipse', x, y, 26, 26)

    def end(x, y):
        svg.add(f'<circle cx="{x}" cy="{y}" r="15" fill="white" stroke="{BLUE}" stroke-width="2.5"/>')
        svg.add(f'<circle cx="{x}" cy="{y}" r="9" fill="{BLUE}"/>')
        return Node('ellipse', x, y, 30, 30)

    def arrow(pts):
        svg.line(pts, head='filled')

    def guard(x, y, text, anchor='middle'):
        svg.text(x, y, text, size=13, anchor=anchor, bg=True)

    A, E = 360, 120          # first column and its side branch
    B, C = 800, 1060          # second column and its side branch
    s = start(A, 40)
    fill = act(A, 120, 'Fill in New Request form\n(title, category, urgency, photos)', w=230)
    d1 = decision(A, 215)
    err1 = act(E, 215, 'Show the form again\nwith field errors', w=190)
    store = act(A, 310, 'Store request\n(status pending)')
    feed = act(A, 405, 'Technician opens feed of\nrequests in own specialty', w=220)
    send = act(A, 500, 'Technician sends offer\n(price, ETA, note)')
    d2 = decision(A, 595)
    err2 = act(E, 595, 'Show reason,\nno offer stored', w=190)
    keep = act(A, 690, 'Store offer (pending),\nnotify customer')

    arrow([s.bottom(), fill.top()])
    arrow([fill.bottom(), d1.top()])
    arrow([d1.left(), err1.right()]); guard(A - 60, 200, '[not valid]')
    arrow([(E, 187), (E, 120), fill.left()])
    arrow([d1.bottom(), store.top()]); guard(A + 32, 255, '[valid]', anchor='start')
    arrow([store.bottom(), feed.top()])
    arrow([feed.bottom(), send.top()])
    arrow([send.bottom(), d2.top()])
    arrow([d2.left(), err2.right()]); guard(A - 60, 580, '[not allowed]')
    arrow([(E, 567), (E, 405), feed.left()])
    arrow([d2.bottom(), keep.top()]); guard(A + 32, 635, '[allowed]', anchor='start')

    comp = act(B, 120, 'Customer compares offers\n(sort by price / rating / ETA)', w=230)
    arrow([keep.bottom(), (A, 760), (530, 760), (530, 60), (B, 60), comp.top()])
    d3 = decision(B, 215)
    cancel = act(C, 215, 'Cancel request,\nnotify technicians', w=180)
    end1 = end(C, 310)
    accept = act(B, 310, 'Accept offer in one transaction\n(request accepted, other\noffers rejected)', w=240, h=68)
    f = bar(B, 395)
    n1 = act(B - 120, 470, 'Notify the assigned\ntechnician', w=190)
    n2 = act(B + 120, 470, 'Notify the rejected\ntechnicians', w=190)
    j = bar(B, 545)
    startj = act(B, 620, 'Technician starts job\n(request in_progress)', w=210)
    done = act(B, 710, 'Technician marks job completed\n(completed_jobs + 1)', w=240)
    rate = act(B, 800, 'Customer rates the job\n(1–5 stars, comment)', w=210)
    review = act(B, 890, 'Store review,\nrecalculate rating_avg', w=210)
    end2 = end(B, 970)

    arrow([comp.bottom(), d3.top()])
    arrow([d3.right(), cancel.left()]); guard(B + 70, 200, '[cancel]')
    arrow([cancel.bottom(), end1.top()])
    arrow([d3.bottom(), accept.top()]); guard(B + 32, 255, '[accept]', anchor='start')
    arrow([accept.bottom(), f.top()])
    arrow([(B - 120, 399), n1.top()])
    arrow([(B + 120, 399), n2.top()])
    arrow([n1.bottom(), (B - 120, 541)])
    arrow([n2.bottom(), (B + 120, 541)])
    arrow([j.bottom(), startj.top()])
    arrow([startj.bottom(), done.top()])
    arrow([done.bottom(), rate.top()])
    arrow([rate.bottom(), review.top()])
    arrow([review.bottom(), end2.top()])

    # <<system>> box, as in the lecture's Mentcare example: the database the system actions use
    sysbox_x, sysbox_y = 590, 905
    svg.add(f'<rect x="{sysbox_x - 75}" y="{sysbox_y - 30}" width="150" height="60" fill="white" stroke="{BLUE}" stroke-width="2"/>')
    svg.text(sysbox_x, sysbox_y, '«system»\nHomeFix database', size=13)
    arrow([(sysbox_x + 75, sysbox_y), review.left()])
    return svg.save('20-activity-request')


# ---------------------------------------------------------------- state diagrams

def state_box(svg, x, y, name, action, w=190, h=70):
    svg.add(f'<rect x="{x - w / 2}" y="{y - h / 2}" width="{w}" height="{h}" rx="16" ry="16" fill="white" stroke="{BLUE}" stroke-width="2"/>')
    svg.add(f'<line x1="{x - w / 2}" y1="{y - h / 2 + 26}" x2="{x + w / 2}" y2="{y - h / 2 + 26}" stroke="{BLUE}" stroke-width="1.4"/>')
    svg.text(x, y - h / 2 + 14, name, size=15)
    svg.text(x, y + 13, action, size=13)
    return Node('rect', x, y, w, h)


def start_dot(svg, x, y):
    svg.add(f'<circle cx="{x}" cy="{y}" r="12" fill="{BLUE}"/>')
    return Node('ellipse', x, y, 24, 24)


def end_dot(svg, x, y):
    svg.add(f'<circle cx="{x}" cy="{y}" r="14" fill="white" stroke="{BLUE}" stroke-width="2.5"/>')
    svg.add(f'<circle cx="{x}" cy="{y}" r="8" fill="{BLUE}"/>')
    return Node('ellipse', x, y, 28, 28)


def state_request():
    svg = Svg(1140, 640)
    a = lambda pts: svg.line(pts, head='filled')
    t = lambda x, y, s, anchor='middle': svg.text(x, y, s, size=13, anchor=anchor, bg=True)
    s0 = start_dot(svg, 60, 130)
    pend = state_box(svg, 250, 130, 'Pending', 'do: show "Open",\ncollect offers')
    acc = state_box(svg, 600, 130, 'Accepted', 'do: show assigned\ntechnician and price')
    prog = state_box(svg, 950, 130, 'In progress', 'do: technician\nworks on the job')
    comp = state_box(svg, 950, 380, 'Completed', 'do: allow one review\n(edit allowed)')
    canc = state_box(svg, 600, 380, 'Cancelled', 'do: show reason,\nreject open offers')
    exp = state_box(svg, 250, 380, 'Expired', 'do: nothing\n(reserved, no code path)')
    fin = end_dot(svg, 600, 570)

    a([s0.right(), pend.left()]); t(108, 100, 'Create\nrequest')
    # self transition on Pending
    svg.line([(205, 95), (205, 45), (295, 45), (295, 95)], head='filled')
    t(250, 30, 'Edit request / Offer received')
    a([pend.right(), acc.left()]); t(425, 112, 'Accept offer')
    a([acc.right(), prog.left()]); t(775, 112, 'Start job')
    a([prog.bottom(), comp.top()]); t(1010, 255, 'Mark\ncompleted', anchor='start')
    a([(300, 165), (560, 345)]); t(395, 250, 'Cancel\n(customer / admin)')
    a([acc.bottom(), canc.top()]); t(606, 255, 'Cancel\n(customer / admin)', anchor='start')
    a([(900, 165), (640, 345)]); t(815, 250, 'Cancel\n(admin only)')
    a([pend.bottom(), exp.top()]); t(256, 255, 'Expire\n(reserved)', anchor='start')
    a([exp.bottom(), (250, 570), fin.left()])
    a([canc.bottom(), fin.top()])
    a([comp.bottom(), (950, 570), fin.right()])
    return svg.save('15-state-request')


def state_offer():
    svg = Svg(1000, 560)
    a = lambda pts: svg.line(pts, head='filled')
    t = lambda x, y, s, anchor='middle': svg.text(x, y, s, size=13, anchor=anchor, bg=True)
    s0 = start_dot(svg, 60, 150)
    pend = state_box(svg, 300, 150, 'Pending', 'do: wait for the\ncustomer to decide')
    acc = state_box(svg, 800, 150, 'Accepted', 'do: assign technician\nto the request')
    rej = state_box(svg, 800, 330, 'Rejected', 'do: notify the\ntechnician')
    wd = state_box(svg, 300, 360, 'Withdrawn', 'do: hide the offer\nfrom the customer')
    fin = end_dot(svg, 560, 500)

    a([s0.right(), pend.left()]); t(140, 120, 'Submit\noffer')
    svg.line([(255, 115), (255, 60), (345, 60), (345, 115)], head='filled')
    t(300, 42, 'Edit price / ETA')
    a([pend.right(), acc.left()]); t(550, 132, 'Customer accepts this offer')
    a([(395, 175), (705, 315)]); t(545, 265, 'Customer accepts another offer /\nrequest cancelled')
    a([pend.bottom(), wd.top()]); t(306, 270, 'Withdraw', anchor='start')
    a([acc.right(), (930, 150), (930, 500), fin.right()])
    a([rej.bottom(), (800, 470), (575, 490)])
    a([wd.bottom(), (300, 500), fin.left()])
    return svg.save('16-state-offer')


# ---------------------------------------------------------------- render

def render(svg_path):
    with open(svg_path, encoding='utf-8') as f:
        head = f.read(400)
    import re
    w = int(re.search(r'width="(\d+)"', head).group(1))
    h = int(re.search(r'height="(\d+)"', head).group(1))
    png = svg_path[:-4] + '.png'
    url = 'file:///' + svg_path.replace('\\', '/')
    subprocess.run([CHROME, '--headless=new', '--disable-gpu', '--hide-scrollbars',
                    '--force-device-scale-factor=2', f'--window-size={w},{h}',
                    f'--screenshot={png}', url], check=True,
                   stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    print('wrote', os.path.relpath(png, ROOT))


if __name__ == '__main__':
    paths = [context(), usecase_customer(), usecase_technician(), usecase_admin(),
             activity(), state_request(), state_offer()]
    if '--svg-only' not in sys.argv:
        for p in paths:
            render(p)
