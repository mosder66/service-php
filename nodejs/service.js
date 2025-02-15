const express = require('express');
const bodyParser = require('body-parser');
const vm = require('vm');
const crypto = require('crypto');

const app = express();
const port = 3000;

app.use(bodyParser.json());

// 封装一些常用的密码学方法
function md5(value) {
    return crypto.createHash('md5').update(value).digest('hex');
}

function sha256(value) {
    return crypto.createHash('sha256').update(value).digest('hex');
}

// 将这些方法添加到沙箱环境中
app.post('/task', (req, res) => {
    const { code, params } = req.body;

    if (!code) {
        return res.status(400).json({ error: '代码不能为空' });
    }

    // 创建一个沙箱环境，并将密码学方法添加到沙箱中
    const sandbox = { ...params, md5, sha256 };
    const context = vm.createContext(sandbox);

    try {
        const result = vm.runInContext(code, context);
        res.json({ result });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

app.get('/', (req, res) => {
    res.status(404).json({ error: '404 Not Found' });
});

app.listen(port, () => {
    console.log(`Node.js服务器运行在 http://localhost:${port}`);
});
