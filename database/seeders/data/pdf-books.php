<?php

/*
|--------------------------------------------------------------------------
| PDF 电子书资源数据
|--------------------------------------------------------------------------
|
| 供 BookResourceSeeder 使用：每项包含展示信息与对应的 PDF 文件名。
| 文件默认放在 storage/app/private/resources/{slug}.pdf，
| 缺失时会尝试从 BOOKS_SOURCE_DIR（默认 storage/app/imports/books）按 original_name 复制。
|
| 简介与书籍信息来自豆瓣，按书名匹配，版次可能与实际文件不同。
|
*/

return [
    [
        'title' => 'Go语言底层原理剖析',
        'slug' => 'go-language-internals',
        'original_name' => 'Go语言底层原理剖析.pdf',
        'cover' => '/images/resources/go-language-internals.webp',
        'tags' => 'PDF, 电子书, Go',
        'description' => 'Go语言是一门年轻、简捷，但是强大、高效、充满潜力的服务器语言。本书使用浅显易懂的语言与大量图片深入介绍了Go语言编译时、类型系统、语法特性、函数调用规范、并发编程、内存管理与垃圾回收、运行状态监控等模块的使用方法和底层原理，并举例说明了构建大型软件工程需要遵循的设计规则，让作者……',
        'content' => '<h2>内容简介</h2><p>Go语言是一门年轻、简捷，但是强大、高效、充满潜力的服务器语言。本书使用浅显易懂的语言与大量图片深入介绍了Go语言编译时、类型系统、语法特性、函数调用规范、并发编程、内存管理与垃圾回收、运行状态监控等模块的使用方法和底层原理，并举例说明了构建大型软件工程需要遵循的设计规则，让作者系统并完整掌握Go语言隐藏在使用方法背后的底层细节。本书适合有一定工作经验的开发工程师进一步提升自己，以便更好地开发软件、系统架构，并进行工作面试。也可以作为高等院校计算机专业师生学习编程语言设计原理的参考教材</p><h2>书籍信息</h2><table><thead><tr><th>项目</th><th>信息</th></tr></thead><tbody><tr><td>作者</td><td>郑建勋</td></tr><tr><td>豆瓣条目</td><td><a href="https://book.douban.com/subject/35556889/" target="_blank" rel="nofollow noopener">Go语言底层原理剖析</a></td></tr></tbody></table><h2>关于这份文件</h2><p>本站收录的 PDF 电子书，文件大小 20.43 MB，支持在线阅读与下载。</p><p>书籍信息与简介来自豆瓣，按书名匹配，具体版次可能与 PDF 文件不完全一致。</p><blockquote><p>资料整理自网络，仅供个人学习与技术交流使用，请支持正版；如权利人认为侵权，可联系我们删除。</p></blockquote>',
    ],
    [
        'title' => 'JavaScript & jQuery 教程',
        'slug' => 'javascript-jquery-tutorial',
        'original_name' => 'Javascript&jQuery教程_20141027.pdf',
        'cover' => '/images/resources/javascript-jquery-tutorial.webp',
        'tags' => 'PDF, 前端, 电子书',
        'description' => '欢迎选择一种更高效的学习JavaScript和jQuery的方式。你是一名JavaScript新手?或是您曾经向自己的Web页面上添加过一些脚本，但想以一种更好的方式来实现它们？本书非常适合您。本书不仅向您展示如何阅读和编写JavaScript代码，同时还会以一种简单且视觉化的……',
        'content' => '<h2>内容简介</h2><p>欢迎选择一种更高效的学习JavaScript和jQuery的方式。</p><p>你是一名JavaScript新手?或是您曾经向自己的Web页面上添加过一些脚本，但想以一种更好的方式来实现它们？本书非常适合您。本书不仅向您展示如何阅读和编写JavaScript代码，同时还会以一种简单且视觉化的方式，教您有关计算机编程的基础知识。阅读本书之前，您只需要对HTML和CSS有一些了解即可。</p><p>通过将编程理论与用来演示JavaScript和jQuery如何被应用于流行站点之上的示例相结合，本书将教会您如何让网站更具交互性、吸引性、可用性。很快，您就能够像一名程序员那样去思考和编写代码了。</p><h2>书籍信息</h2><table><thead><tr><th>项目</th><th>信息</th></tr></thead><tbody><tr><td>作者</td><td>[美] Jon Duckett</td></tr><tr><td>译者</td><td>杜伟 / 柴晓伟 / 涂曙光</td></tr><tr><td>豆瓣条目</td><td><a href="https://book.douban.com/subject/26433805/" target="_blank" rel="nofollow noopener">JavaScript &amp; jQuery交互式Web前端开发</a></td></tr></tbody></table><h2>关于这份文件</h2><p>本站收录的 PDF 电子书，文件大小 2.85 MB，支持在线阅读与下载。</p><p>书籍信息与简介来自豆瓣，按书名匹配，具体版次可能与 PDF 文件不完全一致。</p><blockquote><p>资料整理自网络，仅供个人学习与技术交流使用，请支持正版；如权利人认为侵权，可联系我们删除。</p></blockquote>',
    ],
    [
        'title' => 'Python编程：从入门到实践',
        'slug' => 'python-crash-course',
        'original_name' => 'Python编程：从入门到实践.pdf',
        'cover' => '/images/resources/python-crash-course.webp',
        'tags' => 'PDF, 电子书, Python',
        'description' => '本书是一本针对所有层次的Python 读者而作的Python 入门书。全书分两部分：第一部分介绍用Python 编程所必须了解的基本概念，包括matplotlib、NumPy 和Pygal 等强大的Python 库和工具介绍，以及列表、字典、if 语句、类、文件与异常、代码测试等……',
        'content' => '<h2>内容简介</h2><p>本书是一本针对所有层次的Python 读者而作的Python 入门书。全书分两部分：第一部分介绍用Python 编程所必须了解的基本概念，包括matplotlib、NumPy 和Pygal 等强大的Python 库和工具介绍，以及列表、字典、if 语句、类、文件与异常、代码测试等内容；第二部分将理论付诸实践，讲解如何开发三个项目，包括简单的Python 2D 游戏开发如何利用数据生成交互式的信息图，以及创建和定制简单的Web 应用，并帮读者解决常见编程问题和困惑。</p><h2>书籍信息</h2><table><thead><tr><th>项目</th><th>信息</th></tr></thead><tbody><tr><td>作者</td><td>[美] 埃里克·马瑟斯</td></tr><tr><td>译者</td><td>袁国忠</td></tr><tr><td>豆瓣条目</td><td><a href="https://book.douban.com/subject/26829016/" target="_blank" rel="nofollow noopener">Python编程</a></td></tr></tbody></table><h2>关于这份文件</h2><p>本站收录的 PDF 电子书，文件大小 19.31 MB，支持在线阅读与下载。</p><p>书籍信息与简介来自豆瓣，按书名匹配，具体版次可能与 PDF 文件不完全一致。</p><blockquote><p>资料整理自网络，仅供个人学习与技术交流使用，请支持正版；如权利人认为侵权，可联系我们删除。</p></blockquote>',
    ],
    [
        'title' => '利用Python进行数据分析',
        'slug' => 'python-for-data-analysis',
        'original_name' => '利用Python进行数据分析.pdf',
        'cover' => '/images/resources/python-for-data-analysis.webp',
        'tags' => 'PDF, 电子书, Python, 数据分析',
        'description' => '“科学计算和数据分析社区已经等待这本书很多年了：大量具体的实践建议，以及大量综合应用方法。本书在未来几年里肯定会成为Python领域中技术计算的权威指南。” ——Fernando Pérez 加州大学伯克利分校 研究科学家，IPython的创始人之一 还在苦苦寻觅用Python……',
        'content' => '<h2>内容简介</h2><p>“科学计算和数据分析社区已经等待这本书很多年了：大量具体的实践建议，以及大量综合应用方法。本书在未来几年里肯定会成为Python领域中技术计算的权威指南。”</p><p>——Fernando Pérez 加州大学伯克利分校 研究科学家，IPython的创始人之一</p><p>还在苦苦寻觅用Python控制、处理、整理、分析结构化数据的完整课程？本书含有大量的实践案例，你将学会如何利用各种Python库（包括NumPy、pandas、matplotlib以及IPython等）高效地解决各式各样的数据分析问题。</p><p>由于作者Wes McKinney是pandas库的主要作者，所以本书也可以作为利用Python实现数据密集型应用的科学计算实践指南。本书适合刚刚接触Python的分析人员以及刚刚接触科学计算的Python程序员。</p><p>•将IPython这个交互式Shell作为你的首要开发环境。</p><h2>书籍信息</h2><table><thead><tr><th>项目</th><th>信息</th></tr></thead><tbody><tr><td>作者</td><td>Wes McKinney</td></tr><tr><td>译者</td><td>唐学韬</td></tr><tr><td>豆瓣条目</td><td><a href="https://book.douban.com/subject/25779298/" target="_blank" rel="nofollow noopener">利用Python进行数据分析</a></td></tr></tbody></table><h2>关于这份文件</h2><p>本站收录的 PDF 电子书，文件大小 8.81 MB，支持在线阅读与下载。</p><p>书籍信息与简介来自豆瓣，按书名匹配，具体版次可能与 PDF 文件不完全一致。</p><blockquote><p>资料整理自网络，仅供个人学习与技术交流使用，请支持正版；如权利人认为侵权，可联系我们删除。</p></blockquote>',
    ],
    [
        'title' => '机器学习实战',
        'slug' => 'machine-learning-in-action',
        'original_name' => '机器学习实战.pdf',
        'cover' => '/images/resources/machine-learning-in-action.webp',
        'tags' => 'PDF, 电子书, 机器学习',
        'description' => '本书分为两大部分：第一部分主要基于Scikit-Learn，介绍机器学习的基础算法；第二部分则使用TensorFlow和Keras，介绍神经网络与深度学习。此外，附录部分的内容也非常丰富，包括课后练习题解答、机器学习项目清单、SVM对偶问题、自动微分和特殊数据结构等。书中内容广……',
        'content' => '<h2>内容简介</h2><p>本书分为两大部分：第一部分主要基于Scikit-Learn，介绍机器学习的基础算法；第二部分则使用TensorFlow和Keras，介绍神经网络与深度学习。此外，附录部分的内容也非常丰富，包括课后练习题解答、机器学习项目清单、SVM对偶问题、自动微分和特殊数据结构等。书中内容广博，覆盖了机器学习的各个领域，不仅介绍了传统的机器学习模型，包括支持向量机、决策树、随机森林和集成方法，还提供了使用Scikit-Learn进行机器学习的端到端训练示例。作者尤其对深度神经网络进行了深入的探讨，包括各种神经网络架构、强化学习，以及如何使用TensorFlow/Keras库来构建和训练神经网络。本书兼顾理论与实战，既适合在校学生，又适合有经验的工程师。</p><h2>书籍信息</h2><table><thead><tr><th>项目</th><th>信息</th></tr></thead><tbody><tr><td>作者</td><td>[法] 奥雷利安·杰龙（Aurélien Géron）</td></tr><tr><td>译者</td><td>宋能辉 / 李娴</td></tr><tr><td>豆瓣条目</td><td><a href="https://book.douban.com/subject/37022272/" target="_blank" rel="nofollow noopener">机器学习实战（原书第3版）</a></td></tr></tbody></table><h2>关于这份文件</h2><p>本站收录的 PDF 电子书，文件大小 22.07 MB，支持在线阅读与下载。</p><p>书籍信息与简介来自豆瓣，按书名匹配，具体版次可能与 PDF 文件不完全一致。</p><blockquote><p>资料整理自网络，仅供个人学习与技术交流使用，请支持正版；如权利人认为侵权，可联系我们删除。</p></blockquote>',
    ],
    [
        'title' => '深入浅出Node.js',
        'slug' => 'nodejs-in-depth',
        'original_name' => '深入浅出Node.js.pdf',
        'cover' => '/images/resources/nodejs-in-depth.webp',
        'tags' => 'PDF, 电子书, Node.js',
        'description' => '本书从不同的视角介绍了Node内在的特点和结构。由首章Node介绍为索引，涉及Node的各个方面，主要内容包含模块机制的揭示、异步I/O实现原理的展现、异步编程的探讨、内存控制的介绍、二进制数据Buffer的细节、Node中的网络编程基础、Node中的Web开发、进程间的消息传递……',
        'content' => '<h2>内容简介</h2><p>本书从不同的视角介绍了Node内在的特点和结构。由首章Node介绍为索引，涉及Node的各个方面，主要内容包含模块机制的揭示、异步I/O实现原理的展现、异步编程的探讨、内存控制的介绍、二进制数据Buffer的细节、Node中的网络编程基础、Node中的Web开发、进程间的消息传递、Node测试以及通过Node构建产品需要的注意事项。最后的附录介绍了Node的安装、调试、编码规范和NPM仓库等事宜。</p><p>本书深入浅出，内容丰富，适合想深入了解Node的人员阅读。</p><h2>书籍信息</h2><table><thead><tr><th>项目</th><th>信息</th></tr></thead><tbody><tr><td>作者</td><td>朴灵</td></tr><tr><td>豆瓣条目</td><td><a href="https://book.douban.com/subject/25768396/" target="_blank" rel="nofollow noopener">深入浅出Node.js</a></td></tr></tbody></table><h2>关于这份文件</h2><p>本站收录的 PDF 电子书，文件大小 5.84 MB，支持在线阅读与下载。</p><p>书籍信息与简介来自豆瓣，按书名匹配，具体版次可能与 PDF 文件不完全一致。</p><blockquote><p>资料整理自网络，仅供个人学习与技术交流使用，请支持正版；如权利人认为侵权，可联系我们删除。</p></blockquote>',
    ],
    [
        'title' => '算法图解（Python 版）',
        'slug' => 'grokking-algorithms',
        'original_name' => '算法图解-python.pdf',
        'cover' => '/images/resources/grokking-algorithms.webp',
        'tags' => 'PDF, 电子书, 算法',
        'description' => '本书示例丰富，图文并茂，以让人容易理解的方式阐释了算法，旨在帮助程序员在日常项目中更好地发挥算法的能量。书中的前三章将帮助你打下基础，带你学习二分查找、大O表示法、两种基本的数据结构以及递归等。余下的篇幅将主要介绍应用广泛的算法，具体内容包括：面对具体问题时的解决技巧，比如，何时……',
        'content' => '<h2>内容简介</h2><p>本书示例丰富，图文并茂，以让人容易理解的方式阐释了算法，旨在帮助程序员在日常项目中更好地发挥算法的能量。书中的前三章将帮助你打下基础，带你学习二分查找、大O表示法、两种基本的数据结构以及递归等。余下的篇幅将主要介绍应用广泛的算法，具体内容包括：面对具体问题时的解决技巧，比如，何时采用贪婪算法或动态规划；散列表的应用；图算法；K最近邻算法。</p><h2>书籍信息</h2><table><thead><tr><th>项目</th><th>信息</th></tr></thead><tbody><tr><td>作者</td><td>[美] Aditya Bhargava</td></tr><tr><td>译者</td><td>袁国忠</td></tr><tr><td>豆瓣条目</td><td><a href="https://book.douban.com/subject/26979890/" target="_blank" rel="nofollow noopener">算法图解</a></td></tr></tbody></table><h2>关于这份文件</h2><p>本站收录的 PDF 电子书，文件大小 17.09 MB，支持在线阅读与下载。</p><p>书籍信息与简介来自豆瓣，按书名匹配，具体版次可能与 PDF 文件不完全一致。</p><blockquote><p>资料整理自网络，仅供个人学习与技术交流使用，请支持正版；如权利人认为侵权，可联系我们删除。</p></blockquote>',
    ],
    [
        'title' => '计算机是怎样跑起来的',
        'slug' => 'how-computers-work',
        'original_name' => '计算机是怎样跑起来的.pdf',
        'cover' => '/images/resources/how-computers-work.webp',
        'tags' => 'PDF, 电子书, 计算机基础',
        'description' => '本书倡导在计算机迅速发展、技术不断革新的今天，回归到计算机的基础知识上。通过探究计算机的本质，提升工程师对计算机的兴趣，在面对复杂的最新技术时，能够迅速掌握其要点并灵活运用。本书以图配文，以计算机的三大原则为开端、相继介绍了计算机的结构、手工汇编、程序流程、算法、数据结构、面向……',
        'content' => '<h2>内容简介</h2><p>本书倡导在计算机迅速发展、技术不断革新的今天，回归到计算机的基础知识上。通过探究计算机的本质，提升工程师对计算机的兴趣，在面对复杂的最新技术时，能够迅速掌握其要点并灵活运用。</p><p>本书以图配文，以计算机的三大原则为开端、相继介绍了计算机的结构、手工汇编、程序流程、算法、数据结构、面向对象编程、数据库、TCP/IP 网络、数据加密、XML、计算机系统开发以及SE 的相关知识。</p><p>图文并茂，通俗易懂，非常适合计算机爱好者和相关从业人员阅读。</p><h2>书籍信息</h2><table><thead><tr><th>项目</th><th>信息</th></tr></thead><tbody><tr><td>作者</td><td>[日] 矢泽久雄</td></tr><tr><td>译者</td><td>胡屹</td></tr><tr><td>豆瓣条目</td><td><a href="https://book.douban.com/subject/26397183/" target="_blank" rel="nofollow noopener">计算机是怎样跑起来的</a></td></tr></tbody></table><h2>关于这份文件</h2><p>本站收录的 PDF 电子书，文件大小 22.44 MB，支持在线阅读与下载。</p><p>书籍信息与简介来自豆瓣，按书名匹配，具体版次可能与 PDF 文件不完全一致。</p><blockquote><p>资料整理自网络，仅供个人学习与技术交流使用，请支持正版；如权利人认为侵权，可联系我们删除。</p></blockquote>',
    ],
    [
        'title' => '高性能 JavaScript（中英双语版）',
        'slug' => 'high-performance-javascript',
        'original_name' => '高性能JavaScript_中英双语版.pdf',
        'cover' => '/images/resources/high-performance-javascript.webp',
        'tags' => 'PDF, 前端, 性能优化, 电子书',
        'description' => '如果你使用JavaScript构建交互丰富的Web应用，那么JavaScript代码可能是造成你的Web应用速度变慢的主要原因。《高性能JavaScript》揭示的技术和策略能帮助你在开发过程中消除性能瓶颈。你将会了解如何提升各方面的性能，包括代码的加载、运行、DOM交互、页面生……',
        'content' => '<h2>内容简介</h2><p>如果你使用JavaScript构建交互丰富的Web应用，那么JavaScript代码可能是造成你的Web应用速度变慢的主要原因。《高性能JavaScript》揭示的技术和策略能帮助你在开发过程中消除性能瓶颈。你将会了解如何提升各方面的性能，包括代码的加载、运行、DOM交互、页面生存周期等。雅虎的前端工程师Nicholas C. Zakas和其他五位JavaScript专家介绍了页面代码加载的最佳方法和编程技巧，来帮助你编写更为高效和快速的代码。你还会了解到构建和部署文件到生产环境的最佳实践，以及有助于定位线上问题的工具。</p><h2>书籍信息</h2><table><thead><tr><th>项目</th><th>信息</th></tr></thead><tbody><tr><td>作者</td><td>Nicholas C.Zakas</td></tr><tr><td>译者</td><td>丁琛 / 赵泽欣</td></tr><tr><td>豆瓣条目</td><td><a href="https://book.douban.com/subject/5362856/" target="_blank" rel="nofollow noopener">高性能JavaScript</a></td></tr></tbody></table><h2>关于这份文件</h2><p>本站收录的 PDF 电子书，文件大小 12.20 MB，支持在线阅读与下载。</p><p>书籍信息与简介来自豆瓣，按书名匹配，具体版次可能与 PDF 文件不完全一致。</p><blockquote><p>资料整理自网络，仅供个人学习与技术交流使用，请支持正版；如权利人认为侵权，可联系我们删除。</p></blockquote>',
    ],
];
