const express = require('express');
const app = express();
const port = 5000;
app.get('/', (req, res) => {
  res.sendFile(__dirname + '/index.html');
});
app.listen(port, () => {
  console.log(`Server listening on port ${port} click http://localhost:${port} to view it in the browser`);
});