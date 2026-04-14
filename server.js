const express = require('express');
const cors    = require('cors');
const fs      = require('fs');
const path    = require('path');

const app    = express();
const PORT   = process.env.PORT || 8000;
const DB     = path.join(__dirname, 'contacts.json');

app.use(cors());
app.use(express.json());
app.use(express.static(__dirname));   // Serve index.html + assets

// ---- DB helpers ----
const readDB  = () => fs.existsSync(DB) ? JSON.parse(fs.readFileSync(DB, 'utf8')) : [];
const writeDB = (data) => fs.writeFileSync(DB, JSON.stringify(data, null, 2));

// ---- GET /api/contacts  (+ ?q=search) ----
app.get('/api/contacts', (req, res) => {
  let contacts = readDB();
  const q = (req.query.q || '').toLowerCase();
  if (q) {
    contacts = contacts.filter(c =>
      (c.name   || '').toLowerCase().includes(q) ||
      (c.email  || '').toLowerCase().includes(q) ||
      (c.phone  || '').toLowerCase().includes(q) ||
      (c.group  || '').toLowerCase().includes(q)
    );
  }
  res.json({ success: true, contacts, total: contacts.length });
});

// ---- POST /api/contacts ----
app.post('/api/contacts', (req, res) => {
  const b = req.body;
  if (!b.name) return res.status(400).json({ success: false, message: 'Name is required' });
  const contacts = readDB();
  const contact  = {
    id:       Date.now(),
    name:     b.name     || '',
    phone:    b.phone    || '',
    email:    b.email    || '',
    address:  b.address  || '',
    age:      Number(b.age)      || 0,
    color:    b.color    || '#667eea',
    url:      b.url      || '',
    dob:      b.dob      || '',
    group:    b.group    || 'Friends',
    priority: Math.max(1, Math.min(10, Number(b.priority) || 5)),
  };
  contacts.push(contact);
  writeDB(contacts);
  res.json({ success: true, contact, message: 'Contact added' });
});
app.put('/api/contacts/:id', (req, res) => {
  const id       = Number(req.params.id);
  const contacts = readDB();
  const idx      = contacts.findIndex(c => c.id === id);
  if (idx === -1) return res.status(404).json({ success: false, message: 'Not found' });
  contacts[idx] = { ...contacts[idx], ...req.body };
  writeDB(contacts);
  res.json({ success: true, message: 'Contact updated' });
});
app.delete('/api/contacts/:id', (req, res) => {
  const id       = Number(req.params.id);
  let contacts   = readDB();
  const before   = contacts.length;
  contacts       = contacts.filter(c => c.id !== id);
  if (contacts.length === before) return res.status(404).json({ success: false, message: 'Not found' });
  writeDB(contacts);
  res.json({ success: true, message: 'Contact deleted' });
});
app.listen(PORT, () => {
  console.log(`✅ Contact Manager running → http://localhost:${PORT}`);
});