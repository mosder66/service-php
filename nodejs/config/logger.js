const morgan = require('morgan');
const winston = require('winston');
const DailyRotateFile = require('winston-daily-rotate-file');
const fs = require('fs');
const path = require('path');

const logDir = path.join(__dirname, '../logs');

if (!fs.existsSync(logDir)) {
    fs.mkdirSync(logDir);
}

// 创建按年月/日分类的日志文件夹
const accessLogDir = path.join(logDir, 'access');
const errorLogDir = path.join(logDir, 'error');
const combinedLogDir = path.join(logDir, 'combined');
const codeExecutionLogDir = path.join(logDir, 'code-execution');

[accessLogDir, errorLogDir, combinedLogDir, codeExecutionLogDir].forEach(dir => {
    if (!fs.existsSync(dir)) {
        fs.mkdirSync(dir, { recursive: true });
    }
});

const logger = winston.createLogger({
    level: 'info',
    format: winston.format.combine(
        winston.format.timestamp({
            format: 'YYYY-MM-DD HH:mm:ss'
        }),
        winston.format.json()
    ),
    transports: [
        new DailyRotateFile({
            filename: path.join(errorLogDir, '%DATE%-error.log'),
            datePattern: 'YYYY-MM-DD',
            zippedArchive: true,
            maxSize: '20m',
            maxFiles: '14d',
            level: 'error'
        }),
        new DailyRotateFile({
            filename: path.join(combinedLogDir, '%DATE%-combined.log'),
            datePattern: 'YYYY-MM-DD',
            zippedArchive: true,
            maxSize: '20m',
            maxFiles: '14d'
        }),
        new winston.transports.Console({
            format: winston.format.combine(
                winston.format.colorize(),
                winston.format.simple()
            )
        })
    ]
});

const codeExecutionLogger = winston.createLogger({
    level: 'info',
    format: winston.format.combine(
        winston.format.timestamp({
            format: 'YYYY-MM-DD HH:mm:ss'
        }),
        winston.format.json()
    ),
    transports: [
        new DailyRotateFile({
            filename: path.join(codeExecutionLogDir, '%DATE%-code-execution.log'),
            datePattern: 'YYYY-MM-DD',
            zippedArchive: true,
            maxSize: '20m',
            maxFiles: '14d'
        })
    ]
});

// 自定义morgan日志格式
const morganFormat = (tokens, req, res) => {
    return [
        tokens.method(req, res),
        tokens.url(req, res),
        tokens.status(req, res),
        tokens.res(req, res, 'content-length'), '-',
        tokens['response-time'](req, res), 'ms',
        JSON.stringify(req.body),
        `Request ID: ${req.requestId}`
    ].join(' ');
};

// 创建morgan中间件
const morganMiddleware = morgan(morganFormat, {
    stream: {
        write: message => {
            logger.info(message.trim());
        }
    }
});

module.exports = { logger, morganMiddleware, codeExecutionLogger };
