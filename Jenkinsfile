
pipeline {

    agent any

    environment {
        DOCKER_IMAGE = 'arkraufkhan/rent-application'
        APP_SERVER = 'ubuntu@13.220.137.229'
        APP_DIR = '/opt/rent'
    }

    triggers {
        githubPush()
    }

    stages {

        stage('Checkout Code') {
            steps {
                checkout scm
            }
        }

        stage('Build Docker Image') {
            steps {
                sh '''
                    docker build \
                    -t $DOCKER_IMAGE:$BUILD_NUMBER \
                    -t $DOCKER_IMAGE:latest .
                '''
            }
        }

        stage('Validate Image') {
            steps {
                sh '''
                    docker image inspect $DOCKER_IMAGE:$BUILD_NUMBER
                '''
            }
        }

        stage('Login to Docker Hub') {
            steps {
                withCredentials([
                    usernamePassword(
                        credentialsId: 'dockerhub-creds',
                        usernameVariable: 'DOCKER_USER',
                        passwordVariable: 'DOCKER_PASS'
                    )
                ]) {
                    sh '''
                        echo "$DOCKER_PASS" | docker login \
                        --username "$DOCKER_USER" \
                        --password-stdin
                    '''
                }
            }
        }

        stage('Push Image to Docker Hub') {
            steps {
                sh '''
                    docker push $DOCKER_IMAGE:$BUILD_NUMBER
                    docker push $DOCKER_IMAGE:latest
                    docker logout
                '''
            }
        }

        stage('Deploy Application') {
            steps {
                sshagent(credentials: ['app-server-ssh-key']) {
                    sh '''
                        ssh $APP_SERVER \
                        "cd $APP_DIR && \
                        APP_IMAGE=$DOCKER_IMAGE:$BUILD_NUMBER \
                        docker compose pull app && \
                        APP_IMAGE=$DOCKER_IMAGE:$BUILD_NUMBER \
                        docker compose up -d --no-deps app"
                    '''
                }
            }
        }

        stage('Deployment Verification') {
            steps {
                sshagent(credentials: ['app-server-ssh-key']) {
                    sh '''
                        ssh $APP_SERVER \
                        "docker ps --filter name=rent_app"
                    '''
                }
            }
        }
    }

    post {
        success {
            echo 'Rent application deployed successfully!'
        }

        failure {
            echo 'Deployment failed. Check Jenkins console output.'
        }

        always {
            echo 'Pipeline execution completed.'
        }
    }
}
