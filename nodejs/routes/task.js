const express = require('express');
const vm = require('vm');
const cryptoUtils = require('../utils/cryptoUtils');
const { codeExecutionLogger } = require('../config/logger');

const router = express.Router();

router.post('/', (req, res) => {
    const { code, params } = req.body;

    if (!code) {
        codeExecutionLogger.error('代码不能为空', { requestId: req.requestId });
        return res.status(400).json({ error: '代码不能为空' });
    }

    // 记录运行的代码
    codeExecutionLogger.info('运行的代码:', { code, requestId: req.requestId });

    // 创建一个沙箱环境，并将密码学方法添加到沙箱中
    const sandbox = { ...params, ...cryptoUtils };
    const context = vm.createContext(sandbox);

    try {
        const result = vm.runInContext(code, context);
        codeExecutionLogger.info('代码执行成功', { result, requestId: req.requestId });
        res.json({ result });
    } catch (error) {
        codeExecutionLogger.error('代码执行失败', { error: error.message, code, requestId: req.requestId });
        res.status(500).json({ error: error.message });
    }
});

module.exports = router;
