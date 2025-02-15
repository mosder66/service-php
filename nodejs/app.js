const express = require('express');
const bodyParser = require('body-parser');
const { logger, accessLogStream, morganFormat } = require('./config/logger');
const taskRouter = require('./routes/task');
const morgan = require("morgan");
const { v4: uuidv4 } = require('uuid');

const app = express();
const port = 3000;

app.use(bodyParser.json());

// 生成唯一的请求ID
app.use((req, res, next) => {
    req.requestId = uuidv4();
    next();
});

app.use(morgan(morganFormat, { stream: accessLogStream }));

app.use('/task', taskRouter);

app.get('/', (req, res) => {
    logger.info('访问根路径', { requestId: req.requestId });
    res.status(404).json({ error: '404 Not Found' });
});

app.listen(port, () => {
    logger.info(`Node.js服务器运行在 http://localhost:${port}`);
});
