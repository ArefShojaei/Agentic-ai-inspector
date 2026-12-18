// core/queue.dart — Queue System (#169) + Job (#170) + Worker (#171)
// + Retry (#174) + Failed Jobs (#175) — صف درون‌حافظه‌ای.

library;

import 'config.dart';
import 'events.dart';

/// یک کار صف: نوع + payload + تعداد تلاش.
class Job {
  final String type; // مثلا email.welcome
  final Map<String, dynamic> payload;
  int attempts = 0;
  bool done = false;
  bool failed = false;
  Job(this.type, this.payload);

  /// اجراکننده‌ی این نوع job — در bootstrap پر می‌شود.
  static final Map<String, bool Function(Map<String, dynamic>)> handlers = {};
}

class Queue {
  final List<Job> _jobs = [];
  final List<Job> _failed = [];
  final Logger logger;
  final Config config;

  Queue(this.logger, this.config);

  void push(String type, Map<String, dynamic> payload) {
    _jobs.add(Job(type, payload));
    logger.info('queue.push: $type');
  }

  int get pending => _jobs.where((j) => !j.done && !j.failed).length;

  List<Job> get failedJobs => List.unmodifiable(_failed);

  /// Worker: صف را تا آخر پردازش می‌کند — job ناموفق تا maxRetries تلاش می‌شود.
  void workAll() {
    var maxRetries = config.intOf('queue.maxRetries');
    for (var job in List<Job>.from(_jobs)) {
      if (job.done || job.failed) continue;
      var handler = Job.handlers[job.type];
      while (!job.done && job.attempts < maxRetries) {
        job.attempts++;
        try {
          var ok = handler != null && handler(job.payload);
          if (ok) {
            job.done = true;
            logger.info('queue.done: ${job.type} (تلاش ${job.attempts})');
          } else {
            logger.warn('queue.retry: ${job.type} شکست (تلاش ${job.attempts})');
          }
        } catch (e) {
          logger.warn('queue.retry: ${job.type} خطا: $e (تلاش ${job.attempts})');
        }
      }
      if (!job.done) {
        job.failed = true;
        _failed.add(job);
        logger.error('queue.failed: ${job.type} بعد از $maxRetries تلاش');
      }
    }
  }
}
